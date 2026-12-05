<?php

namespace App\Console\Commands;

use App\Models\Content;
use Illuminate\Console\Command;

class PublishScheduled extends Command
{
    protected $signature = 'cms:publish-scheduled';

    protected $description = 'نشر المحتوى المجدول الذي حان وقت نشره';

    public function handle(): int
    {
        $due = Content::query()
            ->where('status', Content::STATUS_SCHEDULED)
            ->where(function ($q) {
                $q->where('published_at', '<=', now())
                    ->orWhere(function ($q2) {
                        $q2->whereNull('published_at')
                            ->where('scheduled_at', '<=', now());
                    });
            })
            ->get();

        foreach ($due as $content) {
            $content->status = Content::STATUS_PUBLISHED;
            $content->published_at = $content->published_at ?? $content->scheduled_at ?? now();
            $content->scheduled_at = null;
            $content->save();

            $this->info("نُشر: {$content->title} ({$content->slug})");
        }

        $this->info("تم نشر {$due->count()} عنصر مجدول.");

        return self::SUCCESS;
    }
}
