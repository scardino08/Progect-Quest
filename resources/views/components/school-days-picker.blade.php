@props(['selected' => []])

<fieldset class="flex w-full flex-col gap-1 text-sm">
    <legend class="mb-1 text-ink/50 dark:text-white/50">Giorni di lezione</legend>
    <div class="flex flex-wrap gap-2">
        @foreach (\App\Models\SchoolClass::WEEK_DAYS as $day => $dayName)
            <label class="flex items-center gap-1.5 rounded-full border border-ink/10 px-3 py-1 dark:border-white/10">
                <input type="checkbox" name="school_days[]" value="{{ $day }}" class="size-4 accent-iris" @checked(in_array($day, array_map('intval', $selected), true))>
                {{ ucfirst($dayName) }}
            </label>
        @endforeach
    </div>
</fieldset>
