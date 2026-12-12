<?php

namespace App\Actions\Contacts;

use App\Models\Vendor;
use Illuminate\Validation\ValidationException;

/** Reads a CSV (phone,name,email,tags). Tags may be separated with | or ;. Bad rows are skipped, not fatal. */
class ImportContactsAction
{
    public function __construct(protected CreateContactAction $create) {}

    /** @return array{added:int, skipped:int} */
    public function execute(Vendor $vendor, string $csvPath): array
    {
        $file = fopen($csvPath, 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), fgetcsv($file) ?: []);
        if (! in_array('phone', $header, true)) {
            throw ValidationException::withMessages(['file' => 'The first row must contain a "phone" column.']);
        }

        $added = $skipped = 0;
        while (($row = fgetcsv($file)) !== false) {
            $record = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
            try {
                $tags = isset($record['tags']) ? implode(',', preg_split('/[|;]/', (string) $record['tags'])) : null;
                $this->create->execute($vendor, (string) $record['phone'], $record['name'] ?? null, $record['email'] ?? null, $tags, 'import');
                $added++;
            } catch (ValidationException) {
                $skipped++;
            }
        }
        fclose($file);
        return ['added' => $added, 'skipped' => $skipped];
    }
}
