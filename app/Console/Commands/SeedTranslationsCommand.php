<?php

namespace App\Console\Commands;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class SeedTranslationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:seed-large {count=100000} {--chunk=1000}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed a large translation dataset for scalability testing.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = max((int) $this->argument('count'), 1);
        $chunkSize = max((int) $this->option('chunk'), 100);

        $locales = Collection::make([
            'en' => 'English',
            'fr' => 'French',
            'es' => 'Spanish',
        ])->mapWithKeys(
            fn (string $name, string $code): array => [
                $code => Locale::query()->firstOrCreate(['code' => $code], ['name' => $name])->id,
            ]
        );

        $tagIds = Collection::make(['mobile', 'desktop', 'web', 'marketing', 'checkout'])
            ->map(fn (string $name) => Tag::query()->firstOrCreate(['name' => $name])->id)
            ->all();

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        foreach (range(0, (int) ceil($count / $chunkSize) - 1) as $chunkIndex) {
            $batchSize = min($chunkSize, $count - ($chunkIndex * $chunkSize));

            if ($batchSize <= 0) {
                continue;
            }

            foreach (range(0, $batchSize - 1) as $offset) {
                $sequence = ($chunkIndex * $chunkSize) + $offset + 1;

                $translation = Translation::query()->create([
                    'key' => sprintf('feature.%s.label_%d', fake()->unique()->slug(2, '.'), $sequence),
                ]);

                foreach ($locales as $code => $localeId) {
                    $translation->texts()->create([
                        'locale_id' => $localeId,
                        'content' => strtoupper($code).' '.fake()->sentence(6),
                    ]);
                }

                $translation->tags()->sync(Arr::random($tagIds, random_int(1, min(3, count($tagIds)))));
                $bar->advance();
            }
        }

        $bar->finish();
        $this->newLine(2);
        $this->info(sprintf('Seeded %d translations.', $count));

        return self::SUCCESS;
    }
}
