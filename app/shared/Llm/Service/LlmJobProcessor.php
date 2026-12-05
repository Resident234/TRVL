<?php

declare(strict_types=1);

namespace app\shared\Llm\Service;

use app\shared\Llm\Contract\LlmJobQueueInterface;
use app\shared\Llm\Dto\LlmAnswer;
use app\shared\Llm\Dto\LlmJobData;
use app\shared\Llm\Infrastructure\LlmRequestException;
use app\shared\Llm\Infrastructure\StyleSampleUnavailableException;
use app\shared\Settings\Service\PublicationSettingsService;

/**
 * One cron step of the background queue: the jobs the form put in are read,
 * sent through the two calls of Task 8, and answered back into their rows.
 *
 * The step is a minute and a stylization is longer, so the next tick finds the
 * lock held and leaves empty-handed — the same session-level advisory lock the
 * forum scans take. It is asked for before a row is touched and released in a
 * finally block, so a refused job cannot hold the queue shut.
 *
 * A row is stylized in the style named by the row, not in the style active now:
 * the writer is free to move the choice on the settings page while the job
 * waits, and the row already says what was asked for.
 */
final class LlmJobProcessor
{
    public const LOCK_CODE = 'llm_job';

    public const PURGE_AFTER_DAYS = 3;

    public function __construct(
        private readonly LlmJobQueueInterface $queue,
        private readonly LlmTextService $text,
        private readonly PublicationSettingsService $settings,
    ) {
    }

    /**
     * @return array{locked: bool, reclaimed: int, purged: int, processed: int, done: int, failed: int}
     */
    public function drain(): array
    {
        if (!$this->queue->acquireLock(self::LOCK_CODE)) {
            return [
                'locked' => true,
                'reclaimed' => 0,
                'purged' => 0,
                'processed' => 0,
                'done' => 0,
                'failed' => 0,
            ];
        }

        try {
            $reclaimed = $this->queue->reclaimStale($this->staleHorizon());
            $purged = $this->queue->purgeFinished($this->purgeHorizon());

            $processed = 0;
            $done = 0;
            $failed = 0;

            while (true) {
                $job = $this->queue->claim(LlmJobData::KIND_STYLE, $this->now());
                if ($job === null) {
                    break;
                }

                $processed++;

                try {
                    \Yii::info((string) json_encode([
                        'event' => 'job_started',
                        'jobId' => $job->id,
                        'kind' => $job->kind,
                        'style' => $job->styleName,
                        'textLength' => mb_strlen($job->sourceText),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'llm.queue');

                    if ($job->partOrder === LlmJobData::PART_ORDER_ALL) {
                        $answers = $this->text->stylizePartsIn($job->styleName, $this->partsOf($job));
                        [$resultText, $resultFormatting] = $this->partsAnswer($answers);
                    } else {
                        $answer = $this->text->stylizeIn($job->styleName, $job->sourceText, $job->sourceFormatting);
                        $resultText = $answer->text;
                        $resultFormatting = $answer->formattingJson();
                    }

                    $this->queue->markDone($job->id, $resultText, $resultFormatting, $this->now());
                    \Yii::info((string) json_encode([
                        'event' => 'job_done',
                        'jobId' => $job->id,
                        'resultLength' => mb_strlen($resultText),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'llm.queue');
                    $done++;
                } catch (LlmRequestException | StyleSampleUnavailableException $e) {
                    $this->queue->markFailed($job->id, $e->getMessage(), $this->now());
                    \Yii::error((string) json_encode([
                        'event' => 'job_failed',
                        'jobId' => $job->id,
                        'style' => $job->styleName,
                        'statusCode' => $e instanceof LlmRequestException ? $e->statusCode() : null,
                        'retryable' => $e instanceof LlmRequestException ? $e->isRetryable() : false,
                        'error' => $e->getMessage(),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'llm.queue');
                    $failed++;
                }
            }

            return [
                'locked' => false,
                'reclaimed' => $reclaimed,
                'purged' => $purged,
                'processed' => $processed,
                'done' => $done,
                'failed' => $failed,
            ];
        } finally {
            $this->queue->releaseLock(self::LOCK_CODE);
        }
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * A row still running after twice the timeout of its own call was left by a
     * container that died mid-call — the call could not have outlived that much,
     * so the row goes back to the queue and the next step does it again.
     */
    private function staleHorizon(): string
    {
        $seconds = 2 * $this->settings->intValue('llmTimeoutSeconds');

        return gmdate('Y-m-d H:i:s', time() - $seconds);
    }

    /**
     * The answers of finished jobs are read by the form for three days and then
     * they are only weight in the table; the same step sweeps them out, so no
     * separate cron line exists for the cleanup.
     */
    private function purgeHorizon(): string
    {
        return gmdate('Y-m-d H:i:s', time() - self::PURGE_AFTER_DAYS * 86400);
    }

    /**
     * The parts an all-parts row carries in its source half. The row was built by
     * the form, so a payload that no longer parses is a broken row rather than a
     * reason to touch the rest of the queue.
     *
     * @return array<int, array{text: string, formatting: string}>
     */
    private function partsOf(LlmJobData $job): array
    {
        $decoded = json_decode($job->sourceText, true);
        if (!is_array($decoded) || !isset($decoded['parts']) || !is_array($decoded['parts'])) {
            throw new LlmRequestException('Задача не несёт частей публикации.');
        }

        $parts = [];
        foreach ($decoded['parts'] as $item) {
            if (!is_array($item) || !isset($item['text']) || !is_string($item['text'])) {
                throw new LlmRequestException('В задаче одной из частей нет текста.');
            }

            $parts[] = [
                'text' => $item['text'],
                'formatting' => is_string($item['formatting'] ?? null) ? $item['formatting'] : '[]',
            ];
        }

        if ($parts === []) {
            throw new LlmRequestException('Задача не несёт частей публикации.');
        }

        return $parts;
    }

    /**
     * The two halves a done row keeps: the answer as the reader sees it in the
     * dialog, and the same answer as the machine reads it part by part.
     *
     * @param LlmAnswer[] $answers
     * @return array{0: string, 1: string}
     */
    private function partsAnswer(array $answers): array
    {
        $lines = [];
        $parts = [];
        foreach ($answers as $index => $answer) {
            $lines[] = 'Часть ' . ($index + 1) . ":\n" . $answer->text;
            $parts[] = [
                'text' => $answer->text,
                'formatting' => $answer->formattingJson(),
            ];
        }

        return [
            implode("\n\n", $lines),
            (string) json_encode(['parts' => $parts], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }
}
