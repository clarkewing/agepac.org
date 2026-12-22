<?php

namespace App\Console\Commands;

use App\Enums\ClassCourse;
use App\Enums\GoverningBody;
use App\Models\Mandate;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Str;

class ImportMandates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mandates:import
        {--dry-run : Match members and find photos without writing anything}
        {--member=* : Match a name to an account by hand, as "Name=username"}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import the board and council from the public site config, matching each person to their account. Nothing is written unless everyone is matched.';

    public function handle(): int
    {
        if (Mandate::query()->exists()) {
            $this->error('Mandates already exist; importing again would duplicate them.');

            return static::FAILURE;
        }

        $unknown = $this->manualMatches()->keys()->diff(
            collect(GoverningBody::cases())->flatMap(fn (GoverningBody $governingBody) => collect(config("public-site.{$governingBody->value}"))->pluck('name')),
        );

        if ($unknown->isNotEmpty()) {
            $this->error("Not on the team page: {$unknown->implode(', ')}. Copy the name exactly in --member=\"Name=username\".");

            return static::FAILURE;
        }

        $users = User::approved()->get();

        $entries = collect(GoverningBody::cases())->flatMap(
            fn (GoverningBody $governingBody) => collect(config("public-site.{$governingBody->value}"))
                ->map(function (array $member) use ($governingBody, $users) {
                    [$user, $match] = $this->matchUser($member, $users);
                    $photo = $this->photoPath($member);

                    return (object) [
                        'governing_body' => $governingBody,
                        'member' => $member,
                        'user' => $user,
                        'match' => $match,
                        'photo' => $photo,
                    ];
                }),
        );

        $this->table(
            ['Governing body', 'Name', 'Position', 'Class', 'Account', 'Photo'],
            $entries->map(fn (object $entry): array => [
                $entry->governing_body->value,
                $entry->member['name'],
                // The council has no class to match by, but its positions often name one.
                html_entity_decode($entry->member['title']),
                $entry->member['promotion'] ?? '',
                $entry->match,
                $entry->photo !== null ? File::basename($entry->photo) : 'none',
            ]),
        );

        $unmatched = $entries->whereNull('user')->count();

        if ($unmatched > 0) {
            $this->error("{$unmatched} of {$entries->count()} people are not matched to a single account. Match them with --member=\"Name=username\".");

            return static::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->comment('Dry run: nothing was written.');

            return static::SUCCESS;
        }

        DB::transaction(fn () => $entries->each(fn (object $entry) => Mandate::create([
            'user_id' => $entry->user->getKey(),
            'governing_body' => $entry->governing_body,
            // Titles hold HTML entities, such as non-breaking hyphens between years.
            'position' => html_entity_decode($entry->member['title']),
            'bio' => ($entry->member['bio'] ?? null) ?: null,
            'job' => ($entry->member['job'] ?? null) ?: null,
            'linkedin_url' => ($entry->member['linkedin'] ?? null) ?: null,
            'photo_path' => $entry->photo !== null
                ? Mandate::storePhoto(Image::fromPath($entry->photo))
                : null,
        ])));

        $this->info("{$entries->count()} mandates imported.");

        return static::SUCCESS;
    }

    /**
     * Match a person by name, ignoring case and accents, and by class when the
     * config gives one, so that nobody is mistaken for a namesake.
     *
     * @param  array<string, string>  $member
     * @param  Collection<int, User>  $users
     * @return array{?User, string} The account, and how the match went.
     */
    protected function matchUser(array $member, Collection $users): array
    {
        $describe = fn (User $user): string => "{$user->username} ({$user->shortClass()})";

        $username = $this->manualMatches()->get($member['name']);

        $namesakes = $username !== null
            ? $users->where('username', $username)
            : $users->filter(fn (User $user): bool => Str::slug($user->name) === Str::slug($member['name']));

        if ($namesakes->isEmpty()) {
            return [null, 'NOT FOUND among approved accounts'];
        }

        $matches = $username === null && isset($member['promotion'])
            ? $namesakes->filter(fn (User $user): bool => $this->isInClass($user, $member['promotion']))
            : $namesakes;

        return match ($matches->count()) {
            0 => [null, 'OTHER CLASS: '.$namesakes->map($describe)->implode(', ')],
            1 => [$matches->first(), $describe($matches->first())],
            default => [null, 'AMBIGUOUS: '.$matches->map($describe)->implode(', ')],
        };
    }

    /**
     * @return SupportCollection<string, string> Usernames by the name they are matched to.
     */
    protected function manualMatches(): SupportCollection
    {
        return collect($this->option('member'))
            ->mapWithKeys(fn (string $pair): array => [Str::beforeLast($pair, '=') => Str::afterLast($pair, '=')]);
    }

    protected function isInClass(User $user, string $class): bool
    {
        $course = Str::beforeLast($class, ' ');

        return $user->class_course === ($course === 'CP ATPL' ? ClassCourse::PREPA_ATPL : ClassCourse::tryFrom($course))
               && (string) $user->class_year === Str::afterLast($class, ' ');
    }

    /**
     * The photo the public team page currently shows for the person.
     *
     * @param  array<string, string>  $member
     */
    protected function photoPath(array $member): ?string
    {
        $path = public_path($member['photo'] ?? 'media/leadership/'.Str::slug($member['name']).'.jpg');

        return File::exists($path) ? $path : null;
    }
}
