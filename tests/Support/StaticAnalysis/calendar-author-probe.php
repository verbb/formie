<?php

// Keep the optional Calendar facade double out of the main test process.
require dirname(__DIR__, 2) . '/runtime/verify.php';

class CalendarAuthorFacade
{
    public object $calendars;

    public static function getInstance(): self
    {
        $facade = new self();
        $facade->calendars = new class {
            public function getCalendarById($id) { return (object)['id' => $id]; }
        };

        return $facade;
    }
}
class_alias(CalendarAuthorFacade::class, 'Solspace\\Calendar\\Calendar');

$run = static function(array $config, array $values = [], ?int $eventId = null, ?int $eventAuthorId = null): ?int {
    $event = new class extends \craft\base\Element {
        public ?int $authorId = null;
        public ?int $calendarId = null;
    };
    $event->id = $eventId;
    $event->authorId = $eventAuthorId;
    $integration = new class($config) extends \verbb\formie\integrations\elements\CalendarEvent {
        public $testEvent;
        public array $testValues = [];
        private int $mappingCall = 0;
        public function run($submission) { return $this->executePayload($submission); }
        protected function getElementForPayload(string $elementType, string $identifier, \verbb\formie\elements\Submission $submission, array $criteria = []): \craft\base\ElementInterface { return $this->testEvent; }
        public function getConfigValue(string $key): mixed { return []; }
        public function getFieldMappingValues(\verbb\formie\elements\Submission $submission, ?array $fieldMapping, mixed $fieldSettings = null) {
            return $this->mappingCall++ === 0 ? $this->testValues : [];
        }
        public function beforeSendPayload(\verbb\formie\elements\Submission $submission, string &$endpoint, mixed &$payload, string &$method, string $contentType = 'json'): bool { return false; }
    };
    $integration->calendarId = 1;
    $integration->testEvent = $event;
    $integration->testValues = $values;
    $integration->run(new \verbb\formie\elements\Submission(['siteId' => Craft::$app->getSites()->getPrimarySite()->id]));

    return $event->authorId;
};

echo json_encode([
    'selected' => $run(['defaultAuthorId' => [['id' => 7, 'siteId' => 1]]]),
    'idList' => $run(['defaultAuthorId' => ['8']]),
    'mapped' => $run(['defaultAuthorId' => [['id' => 7]]], ['author' => [9]]),
    'existing' => $run(['defaultAuthorId' => [['id' => 7]]], [], 100, 3),
    'none' => $run([]),
], JSON_THROW_ON_ERROR) . "\n";
