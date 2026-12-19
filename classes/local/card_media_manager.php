<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_adaptivereview\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Permanent storage and delivery metadata for global card media.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class card_media_manager {
    /** File area containing canonical global card audio. */
    public const FILEAREA = 'cardmedia';

    /** Maximum size of one downloaded media file (10 MB). */
    public const MAX_MEDIA_BYTES = 10485760;

    /** @var array MIME types accepted from a Cerego export. */
    private const MEDIA_MIMES = [
        'audio/mpeg',
        'audio/mp3',
        'audio/ogg',
        'audio/wav',
        'audio/x-wav',
        'audio/mp4',
        'image/gif',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Copy all remote media for a newly-created card into Moodle.
     *
     * @param int $cardid Global card ID.
     * @param array $items Parsed media descriptors.
     * @param callable|null $fetcher Optional test fetcher returning content, mimetype, and filename.
     * @param int|null $now Testable timestamp.
     * @return int Number of stored media items.
     */
    public static function import_remote_media(
        int $cardid,
        array $items,
        ?callable $fetcher = null,
        ?int $now = null
    ): int {
        $stored = 0;
        foreach ($items as $item) {
            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '') {
                if (self::is_text_only_example($item)) {
                    self::store_text_example($cardid, $item, $now);
                    $stored++;
                }
                continue;
            }
            if (!csv_importer::valid_cerego_media_url($url)) {
                throw new \invalid_parameter_exception('The Cerego media URL is not allowed.');
            }
            $download = $fetcher ? $fetcher($url) : self::download_media($url);
            self::store_media($cardid, $item, $download, $now);
            $stored++;
        }
        return $stored;
    }

    /**
     * Whether a media descriptor is an example sentence that has text but no recording.
     *
     * @param array $item Parsed media descriptor.
     * @return bool
     */
    private static function is_text_only_example(array $item): bool {
        return (string) ($item['role'] ?? '') === 'example'
            && trim((string) ($item['textcontent'] ?? '')) !== '';
    }

    /**
     * Store an example sentence that has no audio file.
     *
     * The record carries the text and translation only. Its filename and MIME
     * type stay empty, which is how the rest of the plugin recognizes that no
     * recording exists.
     *
     * @param int $cardid Global card ID.
     * @param array $item Parsed media descriptor.
     * @param int|null $now Testable timestamp.
     * @return stdClass Media record.
     */
    public static function store_text_example(int $cardid, array $item, ?int $now = null): \stdClass {
        global $DB;

        $DB->get_record('adaptivereview_cards', ['id' => $cardid], 'id', MUST_EXIST);
        $now = $now ?? time();
        $record = (object) [
            'cardid' => $cardid,
            'role' => 'example',
            'sortorder' => (int) ($item['sortorder'] ?? 0),
            'textcontent' => clean_param((string) ($item['textcontent'] ?? ''), PARAM_CLEANHTML),
            'translation' => clean_param((string) ($item['translation'] ?? ''), PARAM_CLEANHTML),
            'transliteration' => clean_param((string) ($item['transliteration'] ?? ''), PARAM_TEXT),
            'filename' => '',
            'mimetype' => '',
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $record->id = $DB->insert_record('adaptivereview_card_media', $record);
        return $record;
    }

    /**
     * Store one validated audio file and its display metadata.
     *
     * @param int $cardid Global card ID.
     * @param array $item Parsed media descriptor.
     * @param array $download Download data.
     * @param int|null $now Testable timestamp.
     * @return stdClass Media record.
     */
    public static function store_audio(int $cardid, array $item, array $download, ?int $now = null): \stdClass {
        return self::store_media($cardid, $item, $download, $now);
    }

    /**
     * Store one validated media file and its display metadata.
     *
     * @param int $cardid Global card ID.
     * @param array $item Parsed media descriptor.
     * @param array $download Download data.
     * @param int|null $now Testable timestamp.
     * @return stdClass Media record.
     */
    public static function store_media(int $cardid, array $item, array $download, ?int $now = null): \stdClass {
        global $DB;

        $content = (string) ($download['content'] ?? '');
        $mimetype = strtolower(trim((string) ($download['mimetype'] ?? '')));
        $filename = clean_filename((string) ($download['filename'] ?? 'audio.mp3'));
        if ($content === '' || strlen($content) > self::MAX_MEDIA_BYTES) {
            throw new \moodle_exception('ceregoaudiodownloadfailed', 'mod_adaptivereview');
        }
        if (!in_array($mimetype, self::MEDIA_MIMES, true)) {
            throw new \moodle_exception('ceregoaudiotypeinvalid', 'mod_adaptivereview');
        }
        if ($filename === '') {
            $filename = 'audio.mp3';
        }
        \core\antivirus\manager::scan_data($content);
        $DB->get_record('adaptivereview_cards', ['id' => $cardid], 'id', MUST_EXIST);
        $role = (string) ($item['role'] ?? '');
        if (
            !in_array(
                $role,
                [
                'answeraudio',
                'answerimage',
                'distractorimage',
                'example',
                'pronunciation',
                'questionimage',
                ],
                true
            )
        ) {
            throw new \invalid_parameter_exception('Invalid card media role.');
        }
        $now = $now ?? time();
        $record = (object) [
            'cardid' => $cardid,
            'role' => $role,
            'sortorder' => (int) ($item['sortorder'] ?? 0),
            'textcontent' => clean_param((string) ($item['textcontent'] ?? ''), PARAM_CLEANHTML),
            'translation' => clean_param((string) ($item['translation'] ?? ''), PARAM_CLEANHTML),
            'transliteration' => clean_param((string) ($item['transliteration'] ?? ''), PARAM_TEXT),
            'filename' => $filename,
            'mimetype' => $mimetype,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $record->id = $DB->insert_record('adaptivereview_card_media', $record);

        $filerecord = [
            'contextid' => \context_system::instance()->id,
            'component' => 'mod_adaptivereview',
            'filearea' => self::FILEAREA,
            'itemid' => $record->id,
            'filepath' => '/',
            'filename' => $filename,
            'mimetype' => $mimetype,
        ];
        get_file_storage()->create_file_from_string($filerecord, $content);
        return $record;
    }

    /**
     * Get media formatted for the student client.
     *
     * @param int $cardid Card ID.
     * @param int $instanceid Activity instance ID used for access checking.
     * @return array
     */
    public static function get_for_client(int $cardid, int $instanceid): array {
        global $DB;

        $records = $DB->get_records(
            'adaptivereview_card_media',
            ['cardid' => $cardid],
            'role ASC, sortorder ASC, id ASC'
        );
        $result = [];
        foreach ($records as $record) {
            $hasfile = (string) $record->filename !== '';
            $result[] = [
                'id' => (int) $record->id,
                'role' => (string) $record->role,
                'sortorder' => (int) $record->sortorder,
                'textcontent' => (string) ($record->textcontent ?? ''),
                'translation' => (string) ($record->translation ?? ''),
                'transliteration' => (string) ($record->transliteration ?? ''),
                'mimetype' => (string) $record->mimetype,
                'mediaurl' => $hasfile ? (new \moodle_url('/mod/adaptivereview/media.php', [
                    'instanceid' => $instanceid,
                    'mediaid' => $record->id,
                ]))->out(false) : '',
            ];
        }
        return $result;
    }

    /**
     * Clone media records and files when an instructor duplicates a set.
     *
     * @param int $sourcecardid Source card ID.
     * @param int $targetcardid Target card ID.
     * @param int|null $now Testable timestamp.
     */
    public static function clone_card_media(int $sourcecardid, int $targetcardid, ?int $now = null): void {
        global $DB;

        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $records = $DB->get_records('adaptivereview_card_media', ['cardid' => $sourcecardid], 'id ASC');
        foreach ($records as $record) {
            if ((string) $record->filename === '') {
                self::store_text_example($targetcardid, [
                    'sortorder' => $record->sortorder,
                    'textcontent' => $record->textcontent,
                    'translation' => $record->translation,
                    'transliteration' => $record->transliteration,
                ], $now);
                continue;
            }
            $sourcefile = $fs->get_file(
                $contextid,
                'mod_adaptivereview',
                self::FILEAREA,
                $record->id,
                '/',
                $record->filename
            );
            if (!$sourcefile) {
                continue;
            }
            self::store_media($targetcardid, [
                'role' => $record->role,
                'sortorder' => $record->sortorder,
                'textcontent' => $record->textcontent,
                'translation' => $record->translation,
                'transliteration' => $record->transliteration,
            ], [
                'content' => $sourcefile->get_content(),
                'mimetype' => $record->mimetype,
                'filename' => $record->filename,
            ], $now);
        }
    }

    /**
     * Download an audio file using Moodle's redirect-aware SSRF protection.
     *
     * @param string $url Cerego asset URL.
     * @return array
     */
    private static function download_media(string $url): array {
        global $CFG;

        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $content = $curl->get($url, [], [
            'CURLOPT_TIMEOUT' => 45,
            'CURLOPT_CONNECTTIMEOUT' => 15,
            'CURLOPT_MAXFILESIZE' => self::MAX_MEDIA_BYTES,
        ]);
        $info = $curl->get_info();
        if ($curl->get_errno() || !is_string($content) || $content === '' || strlen($content) > self::MAX_MEDIA_BYTES) {
            throw new \moodle_exception('ceregoaudiodownloadfailed', 'mod_adaptivereview');
        }
        $mimetype = strtolower(trim((string) ($info['content_type'] ?? '')));
        if (str_contains($mimetype, ';')) {
            $mimetype = trim(strtok($mimetype, ';'));
        }
        if ($mimetype === 'application/octet-stream') {
            $detector = new \finfo(FILEINFO_MIME_TYPE);
            $mimetype = (string) $detector->buffer($content);
        }
        $filename = basename((string) parse_url($url, PHP_URL_PATH));
        return ['content' => $content, 'mimetype' => $mimetype, 'filename' => $filename];
    }
}
