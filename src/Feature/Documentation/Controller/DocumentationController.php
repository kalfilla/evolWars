<?php

namespace App\Feature\Documentation\Controller;

use App\Core\DateTime\Dates;
use App\Core\Api\Resources;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/** Generates the OpenAPI contract used by the SPA and Swagger UI. */
final class DocumentationController
{
    private const TEXT = ['type' => 'string'];
    private const INT = ['type' => 'integer'];
    private const BOOL = ['type' => 'boolean'];
    private const DATE = ['type' => 'string', 'format' => 'date-time', 'pattern' => Dates::PATTERN];
    private const JSON = 'application/json';

    #[Route('/api/doc.json', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $text = self::TEXT;
        $int = self::INT;
        $bool = self::BOOL;
        $date = self::DATE;
        $role = $this->enum(['member', 'war-arranger', 'admin', 'owner']);
        $attendance = $this->enum(['confirmed', 'declined']);
        $type = $this->enum(['war', 'training', 'other']);
        $status = $this->enum(['draft', 'published', 'cancelled']);
        $recurrence = $this->object([
            'frequency' => $this->enum(['weekly', 'biweekly', 'monthly', 'yearly']),
            'interval' => $int + ['minimum' => 1, 'maximum' => 52],
            'weekdays' => $this->array($int + ['minimum' => 1, 'maximum' => 7]),
            'monthDays' => $this->array($int + ['minimum' => 1, 'maximum' => 31]),
            'monthPosition' => $int + ['minimum' => -1, 'maximum' => 5],
            'count' => $int + ['minimum' => 1, 'maximum' => 260], 'until' => $date,
            'timeZone' => $text + ['example' => 'Europe/Madrid'],
        ], ['frequency']) + ['description' => 'Without count or until, the recurrence has no end date.'];
        $nullableDate = ['anyOf' => [$date, ['type' => 'null']]];
        $nullableInt = ['type' => ['integer', 'null']];
        $nullableText = ['type' => ['string', 'null']];
        $gameAccount = $this->object([
            'gameId' => $int, 'gameName' => $text, 'firstLabel' => $text, 'firstValue' => $nullableText,
            'secondLabel' => $text, 'secondValue' => $nullableText, 'thirdLabel' => $nullableText, 'thirdValue' => $nullableText,
        ], ['gameId', 'firstLabel', 'secondLabel']);
        $personal = array_fill_keys(['firstName', 'lastName', 'secondSurname', 'address', 'province', 'phone', 'website', 'steamId', 'description', 'postalCode'], $nullableText)
            + ['birthDate' => $nullableText + ['format' => 'date'], 'countryId' => $nullableInt, 'provinceId' => $nullableInt, 'localityId' => $nullableInt];
        $user = $this->object([
            'id' => $int, 'username' => $text, 'displayName' => $text, 'email' => $text,
            'emailVerified' => $bool,
            'globalRole' => $this->enum(['member', 'admin', 'superadmin']), 'active' => $bool, 'settings' => $this->object(['theme' => $this->enum(['light', 'dark']), 'density' => $this->enum(['compact', 'standard', 'comfortable']), 'eventsView' => $this->enum(['list', 'calendar']), 'headerTextColor' => $this->enum(['green', 'yellow', 'black'])]), 'avatar' => ['type' => ['string', 'null'], 'description' => 'Square 256 × 256 JPEG image encoded as a data URL.'],
            'hasPassword' => $bool, 'gameAccounts' => $this->array($gameAccount),
        ] + $personal, ['id', 'username', 'displayName', 'globalRole']);
        $gameAccountInput = $gameAccount;
        unset($gameAccountInput['properties']['gameName']);
        $membership = $this->object([
            'id' => $int, 'userId' => $int, 'teamId' => $nullableInt, 'squadId' => $nullableInt,
            'role' => $role, 'state' => $this->enum(['invited', 'active']), 'username' => $text,
        ]);
        $notice = ['title' => $text, 'teamId' => $nullableInt, 'squadId' => $nullableInt, 'body' => $text,
            'priority' => $int + ['minimum' => 0, 'maximum' => 2], 'priorityId' => $nullableInt,
            'contentType' => $this->enum(['simple', 'rich']), 'bodyFormat' => $this->enum(['markdown', 'html']),
            'teamIds' => $this->array($int) + ['description' => 'Replace Team destinations. Omitted on PATCH retains existing Teams. Use empty arrays for both groups to make a notice global.'],
            'squadIds' => $this->array($int) + ['description' => 'Replace Squad destinations. Omitted on PATCH retains existing Squads. Use plural fields without the legacy singular fields.'],
            'emailRequested' => $bool + ['description' => 'Records an email delivery request.'],
            'acknowledgementRequired' => $bool, 'expiresAt' => $nullableDate];
        $fieldDefinition = $this->object([
            'key' => $text, 'label' => $text, 'phase' => $this->enum(['event', 'result']),
            'type' => $this->enum(['text', 'number', 'boolean', 'choice']), 'required' => $bool,
            'options' => $this->array($text), 'order' => $int,
        ], ['key', 'label', 'phase', 'type']);
        $fieldValues = ['type' => 'object', 'additionalProperties' => ['type' => ['string', 'number', 'boolean', 'null']],
            'description' => 'Keys must be defined for this game and phase. A null value clears an optional field.'];
        $scopeItem = $this->object([
            'id' => $int, 'kind' => $this->enum(['team', 'squad']), 'name' => $text,
            'parentId' => $nullableInt, 'parentName' => $nullableText,
        ]);
        $event = [
            'gameId' => $nullableInt, 'eventTypeId' => $nullableInt, 'mapId' => $nullableInt, 'serverId' => $nullableInt,
            'eventFields' => $fieldValues,
            'matchMode' => ['type' => ['string', 'null'], 'enum' => ['official', 'pcw', null]],
            'difficultyId' => $nullableInt, 'difficulty' => $text,
            'title' => $text, 'type' => $type, 'startsAt' => $date, 'endsAt' => $date,
            'description' => $text, 'comments' => $text, 'opponent' => $text, 'server' => $text, 'map' => $text,
        ];
        $profile = $user;
        $profile['properties']['role'] = $user['properties']['globalRole'];
        $profile['properties']['memberships'] = $this->array($membership);
        $tokens = $this->object([
            'accessToken' => $text, 'refreshToken' => $text, 'tokenType' => $text, 'expiresIn' => $int, 'user' => $profile,
        ], ['accessToken', 'tokenType', 'expiresIn', 'user']);
        $catalog = ['kind' => $this->enum(\App\Feature\Catalog\Application\Catalog::KINDS), 'name' => $text, 'code' => $text, 'parentId' => $nullableInt];
        $entry = $this->object(['id' => $int] + $catalog);
        $paths = [
            '/changelog' => ['get' => $this->op('Read version and Markdown changelog',
                $this->object(['version' => $text, 'markdown' => $text], ['version', 'markdown']), public: true)],
            '/catalog' => [
                'get' => $this->op('List catalog entries, optionally filtered by kind or parentId', $this->array($entry), query: ['kind' => $this->enum(\App\Feature\Catalog\Application\Catalog::KINDS), 'parentId' => $int]),
                'post' => $this->op('Create catalog entry', $entry, $this->object($catalog, ['kind', 'name']), 201),
            ],
            '/catalog/{id}' => [
                'patch' => $this->op('Update changed catalog fields', $entry, $this->object(['name' => $text, 'code' => $text])),
                'delete' => $this->op('Delete catalog entry', code: 204),
            ],
        ];
        $servers = ['serverIds' => $this->array($int),
            'defaultServerId' => $nullableInt + ['description' => 'ID of an assigned server. Null clears the default. Removing the assigned server also clears it.']];
        $teamSettings = ['gameIds' => $this->array($int)] + $servers;
        $shapes = [
            'users' => [$user, $this->userInput($user, $gameAccountInput, $text), ['username', 'email']],
            'teams' => [$this->object(['id' => $int, 'name' => $text, 'standalone' => $bool, 'hasEvents' => $bool, 'hasOrganizers' => $bool] + $teamSettings), ['name' => $text] + $teamSettings, ['name']],
            'squads' => [$this->object(['id' => $int, 'name' => $text, 'teamId' => $int, 'teamName' => $text] + $servers), ['name' => $text, 'teamId' => $int] + $servers, ['name', 'teamId']],
            'announcements' => [$this->object($notice + [
                'id' => $int, 'authorId' => $nullableInt, 'createdAt' => $date, 'seenAt' => $nullableDate, 'readAt' => $nullableDate,
                'hiddenAt' => $nullableDate, 'active' => $bool, 'acknowledgedAt' => $nullableDate, 'canManage' => $bool,
                'scopeType' => $this->enum(['global', 'team', 'squad', 'multiple']),
            ]), $notice, ['title', 'body']],
            'events' => [$this->object($event + [
                'id' => $int, 'scopes' => $this->array($scopeItem), 'fieldSchema' => $this->array($fieldDefinition), 'authorId' => $nullableInt, 'seriesId' => ['type' => ['string', 'null']],
                'status' => $status, 'updatedAt' => $date, 'attendance' => ['anyOf' => [$attendance, ['type' => 'null']]],
                'roundsWon' => $nullableInt, 'roundsLost' => $nullableInt, 'selected' => $bool,
                'lineup' => $this->array($this->object(['userId' => $int, 'displayName' => $text])), 'occurrenceIds' => $this->array($int),
                'start' => $date, 'end' => $date, 'comments' => $text, 'canRespond' => $bool, 'canEdit' => $bool, 'canOrganize' => $bool, 'canRecordResult' => $bool,
                'gameName' => ['type' => ['string', 'null']], 'eventTypeName' => ['type' => ['string', 'null']], 'result' => ['type' => ['object', 'null']],
            ]), $event, ['title', 'startsAt', 'endsAt']],
        ];
        $paths['/catalog/batch']['post'] = $this->op('Create catalog entries in one transaction', $this->array($entry),
            $this->object(['entries' => $this->array($this->object($catalog, ['kind', 'name'])) + ['minItems' => 1, 'maxItems' => 100]], ['entries']), 201);
        $dates = ['start' => $date, 'end' => $date];
        foreach ($shapes as $name => [$output, $input, $required]) {
            $filter = ['sort' => $this->enum(['id', ...Resources::SORT[$name]]), 'order' => $this->enum(['asc', 'desc']),
                'ciai' => $bool + ['default' => true, 'description' => 'Case- and accent-insensitive matching is enabled by default. Set false for case- and accent-sensitive matching.']];
            foreach (Resources::FILTERS[$name] as $field => $kind) {
                $filter[$field] = match ($kind) {
                    'id', 'int' => $int, 'bool' => $bool, default => $text,
                };
            }
            if (in_array($name, ['announcements', 'events'], true)) {
                $filter += $dates;
            }
            $paths["/$name"] = [
                'get' => $this->op('List '.$name, $this->page($output), query: $this->pagination() + $filter),
                'post' => $this->op('Create '.$name, $output, $this->object($input + ($name === 'events' ? ['recurrence' => $recurrence] : []), $required)
                    + ($name === 'events' ? ['oneOf' => [['required' => ['teamId']], ['required' => ['squadId']]]] : []), 201),
            ];
            $paths["/$name/{id}"] = [
                'get' => $this->op('Read '.$name, $output),
                'patch' => $this->op('Update changed fields of '.$name, $output, $this->object($input)),
                'put' => $this->op('Update changed fields of '.$name.' (compatibility alias)', $output, $this->object($input)),
                'delete' => $this->op('Delete '.$name, code: 204),
            ];
        }
        $scopeIds = $this->array($int) + ['maxItems' => 100];
        $eventsCreated = ['oneOf' => [$shapes['events'][0], $this->object(['events' => $this->array($shapes['events'][0])], ['events'])]];
        $paths['/events']['post'] = $this->op('Create an event or an atomic batch of independent events', $eventsCreated,
            $this->object($event + ['teamIds' => $scopeIds, 'squadIds' => $scopeIds, 'recurrence' => $recurrence,
                'separateByScope' => $bool + ['default' => false]], ['title', 'startsAt', 'endsAt'])
                + ['anyOf' => [['required' => ['teamIds'], 'properties' => ['teamIds' => ['minItems' => 1]]],
                    ['required' => ['squadIds'], 'properties' => ['squadIds' => ['minItems' => 1]]]]], 201);
        $fieldsSchema = $this->object(['fields' => $this->array($fieldDefinition)], ['fields']);
        $paths['/games/{id}/event-fields'] = [
            'get' => $this->op('Read the game field configuration for future events', $fieldsSchema),
            'patch' => $this->op('Replace the game field configuration as superadmin', $fieldsSchema, $fieldsSchema),
        ];
        $paths['/teams/{id}/convert-to-squad']['post'] = $this->op('Convert a standalone team into a new squad',
            $shapes['squads'][0], $this->object(['name' => $text, 'teamId' => $int]), 201);
        $paths['/squads/{id}/convert-to-team']['post'] = $this->op('Convert a squad into a standalone team',
            $shapes['teams'][0], $this->object(['name' => $text]), 201);
        foreach (['teams', 'squads'] as $scope) {
            $paths["/$scope/{id}/memberships"]['get'] = $this->op('List memberships', $this->page($membership), query: $this->pagination() + [
                'role' => $role, 'state' => $membership['properties']['state'], 'order' => $this->enum(['asc', 'desc']),
            ]);
            $paths["/$scope/{id}/memberships/{userId}"] = [
                'put' => $this->op('Assign a role or invite a member', $membership, $this->object(['role' => $role, 'invite' => $bool], ['role'])),
                'patch' => $this->op('Update a membership role', $membership, $this->object(['role' => $role])),
                'delete' => $this->op('Remove a membership', code: 204),
            ];
            $invitation = $this->op('Accept or reject an invitation', $membership, $this->object([
                'decision' => $this->enum(['accepted', 'declined']),
            ], ['decision']));
            $invitation['responses']['204'] = ['description' => 'Invitation rejected'];
            $paths["/$scope/{id}/invitation"]['post'] = $invitation;
        }

        $paths['/invitations']['get'] = $this->op('List my invitations', $this->page($membership), query: $this->pagination());
        $paths['/auth/login']['post'] = $this->op('Log in', $tokens, $this->object([
            'username' => $text, 'password' => $text + ['writeOnly' => true], 'remember' => $bool,
        ], ['username', 'password']), public: true);
        $paths['/auth/password-reset']['post'] = $this->op('Request a password reset; always returns the same response whether the account exists or not',
            $this->object(['message' => $text]), $this->object(['email' => $text + ['format' => 'email']], ['email']), 202, public: true);
        $paths['/auth/password-reset/confirm']['post'] = $this->op('Set a new password with a one-time reset token',
            $this->object(['message' => $text]), $this->object(['token' => $text, 'password' => $text + ['writeOnly' => true, 'minLength' => 12, 'maxLength' => 72]], ['token', 'password']), public: true);
        $paths['/auth/email-verification/confirm']['post'] = $this->op('Confirm the signed-in user email address with its one-time link',
            $this->object(['message' => $text]), $this->object(['token' => $text], ['token']), public: true);
        $paths['/auth/google']['post'] = $this->op('Authenticate with the Google OIDC identity linked to this account', $tokens, $this->object([
            'idToken' => $text + ['writeOnly' => true], 'remember' => $bool,
        ], ['idToken']), public: true);
        $paths['/auth/refresh']['post'] = $this->op('Rotate the refresh token', $tokens, $this->object([
            'refreshToken' => $text + ['writeOnly' => true],
        ], ['refreshToken']), public: true);
        $paths['/auth/logout']['post'] = $this->op('Revoke the refresh token', input: $this->object(['refreshToken' => $text]), code: 204, public: true);
        $paths['/auth/me']['get'] = $this->op('Read my account and memberships', $profile);
        $asset = $this->object(['id' => $int, 'kind' => $this->enum(['background', 'logo']), 'name' => $text, 'url' => $text, 'active' => $bool]);
        $paths['/appearance/assets']['get'] = $this->op('List available branding images', $this->array($asset), query: ['kind' => $this->enum(['background', 'logo'])]);
        $upload = $this->op('Upload a header background or login logo', $asset, code: 201);
        $upload['requestBody'] = ['required' => true, 'content' => ['multipart/form-data' => ['schema' => $this->object([
            'name' => $text, 'kind' => $this->enum(['background', 'logo']), 'file' => ['type' => 'string', 'format' => 'binary'],
        ], ['name', 'kind', 'file'])]]];
        $paths['/appearance/assets']['post'] = $upload;
        $paths['/appearance/assets/{id}/activate']['put'] = $this->op('Activate a login logo', $asset);
        $paths['/appearance/logo']['get'] = $this->op('Read the active login logo URL', $this->object(['url' => $text]), public: true);
        $paths['/announcements/{id}/read']['put'] = $this->op('Mark an announcement as read', $this->object(['seenAt' => $date, 'readAt' => $date]));
        $paths['/announcements/{id}/acknowledge']['put'] = $this->op('Confirm receipt once for the current user',
            $this->object(['seenAt' => $date, 'acknowledgedAt' => $date]));
        $paths['/announcements/{id}/acknowledge']['put']['responses']['409'] = ['description' => 'The notice has expired or does not request acknowledgement.'];
        $paths['/announcements/{id}/dismiss']['put'] = $this->op('Dismiss a read announcement for the current user', $this->object(['hiddenAt' => $date]));
        $paths['/announcements/{id}/reads']['get'] = $this->op('List current read receipts', $this->page($this->object([
            'username' => $text, 'userId' => $int, 'seenAt' => $date, 'readAt' => $date, 'hiddenAt' => $nullableDate, 'acknowledgedAt' => $nullableDate,
        ])), query: $this->pagination());
        $paths['/announcements/{id}/reads/{userId}']['delete'] = $this->op('Reset an individual read receipt', code: 204);
        $paths['/announcements/{id}/reads/reset']['put'] = $this->op('Reset all read receipts within the announcement scope',
            $this->object(['reset' => $int]));
        $paths['/announcements/{id}/read-history']['get'] = $this->op('Read announcement history', $this->page($this->object([
            'userId' => $nullableInt, 'actorId' => $nullableInt, 'username' => $text, 'actor' => $text, 'action' => $this->enum(['seen', 'reset', 'dismissed', 'ack']), 'occurredAt' => $date,
        ])), query: $this->pagination() + $dates + ['userId' => $int, 'username' => $text, 'action' => $text, 'order' => $text,
            'ciai' => $bool + ['default' => true, 'description' => 'Case- and accent-insensitive matching is enabled by default. Set false for case- and accent-sensitive matching.']]);
        $paths['/events/{id}/attendance'] = [
            'get' => $this->op('List attendance and the published lineup', $this->page($this->object([
                'userId' => $int, 'displayName' => $text, 'status' => ['anyOf' => [$attendance, ['type' => 'null']]], 'selected' => $bool, 'updatedAt' => $date,
            ])), query: $this->pagination() + ['status' => $attendance]),
            'put' => $this->op('Respond to an event', $this->object(['status' => $attendance, 'updatedAt' => $date]), $this->object(['status' => $attendance], ['status'])),
        ];
        $paths['/events/{id}/attendance/{userId}'] = [
            'put' => $this->op('Add an eligible user to event attendance', $this->object(['userId' => $int, 'displayName' => $text, 'status' => ['anyOf' => [$attendance, ['type' => 'null']]], 'selected' => $bool, 'updatedAt' => $date])),
            'delete' => $this->op('Remove a user from event attendance', code: 204),
        ];
        $paths['/events/{id}/publish']['post'] = $this->op('Publish the event lineup', $shapes['events'][0], $this->object([
            'lineup' => $this->array($int), 'series' => $bool,
        ]));
        $player = [
            'userId' => $int, 'frags' => $int, 'deaths' => $int, 'firstFrags' => $nullableInt,
            'firstDeaths' => $nullableInt, 'secondFrags' => $nullableInt, 'secondDeaths' => $nullableInt,
        ];
        $half = $this->object(['won' => $int, 'lost' => $int], ['won', 'lost']);
        $nullableHalf = ['anyOf' => [$half, ['type' => 'null']]];
        $halves = ['anyOf' => [$this->object(['first' => $nullableHalf, 'second' => $nullableHalf]), ['type' => 'null']]];
        $score = ['roundsWon' => $int, 'roundsLost' => $int, 'roundHalves' => $halves];
        $result = $this->object($score + ['resultFields' => $fieldValues, 'fieldSchema' => $this->array($fieldDefinition), 'players' => $this->array($this->object($player + ['displayName' => $text]))]);
        $halfDelta = ['anyOf' => [$this->object(['won' => $int, 'lost' => $int]), ['type' => 'null']]];
        $deltaHalves = ['anyOf' => [$this->object(['first' => $halfDelta, 'second' => $halfDelta]), ['type' => 'null']]];
        $resultDelta = $this->object(['roundHalves' => $deltaHalves] + $score + ['players' => $this->array($this->object($player, ['userId'])),
            'removePlayerIds' => $this->array($int), 'resultFields' => $fieldValues]) + ['description' => 'Send changed fields only. The first save requires both score fields. For new players provide frags and deaths. Players must have an active scope membership or belong to the selected lineup. Remove an existing player explicitly.'];
        $paths['/events/{id}/result'] = [
            'get' => $this->op('Read an event result', $result),
            'patch' => $this->op('Save changed result fields for an ended, eligible single-scope event', $result, $resultDelta),
            'put' => $this->op('Save changed result fields (compatibility alias)', $result, $resultDelta),
        ];
        $paths['/calendar/token'] = [
            'post' => $this->op('Generate or rotate a calendar subscription URL', $this->object(['url' => $text]), code: 201),
            'delete' => $this->op('Revoke the calendar subscription URL', code: 204),
        ];
        $paths['/calendar/feed/{userToken}.ics']['get'] = $this->op('Subscribe to the personal calendar', $text, public: true, mime: 'text/calendar');
        $paths['/events/{id}/ics']['get'] = $this->op('Download an event as iCalendar', $text, mime: 'text/calendar');
        $number = ['type' => ['number', 'null']];
        $balance = array_fill_keys(['played', 'wins', 'losses', 'draws', 'roundsWon', 'roundsLost', 'roundDifference'], $int)
            + ['winRatio' => $number, 'roundWinRatio' => $number];
        $leader = $this->object(['userId' => $int, 'name' => $text, 'value' => $number, 'infinite' => $bool, 'sample' => $int]);
        $point = ['eventId' => $int, 'date' => $date, 'title' => $text, 'roundsWon' => $int, 'roundsLost' => $int,
            'frags' => $int, 'deaths' => $int, 'ratio' => $number, 'ratioInfinite' => $bool];
        $group = ['key' => $text, 'name' => $text] + $balance;
        $partial = $this->object($balance + array_fill_keys(['frags', 'deaths', 'playerSamples', 'fragSamples', 'deathSamples'], $int));
        $overviewQuery = ['teamIds' => $text + ['description' => 'Comma-separated IDs of Teams visible to the authenticated user.'],
            'squadIds' => $text + ['description' => 'Comma-separated IDs of Squads visible to the authenticated user.']]
            + $dates + ['type' => $type, 'gameId' => $int, 'mode' => $this->enum(['official', 'pcw', 'all']),
                'minimumPercent' => $int + ['minimum' => 0, 'maximum' => 100, 'default' => 30]];
        $paths['/stats/overview']['get'] = $this->op('Read aggregate statistics for all selected visible Teams and Squads', $this->object($balance + [
            'scope' => $text, 'teamIds' => $this->array($int), 'squadIds' => $this->array($int), 'minimumMatches' => $int, 'startingSides' => $this->object(array_fill_keys(['CT', 'TT'], $this->object($balance))),
            'playersWithStats' => $int, 'ranking' => $this->array($this->object(['userId' => $int, 'username' => $text,
                'frags' => $int, 'deaths' => $int, 'difference' => $int, 'ratio' => $number, 'ratioInfinite' => $bool,
                'appearances' => $int, 'mvps' => $int, 'rounds' => $int, 'kpr' => $number, 'dpr' => $number])),
            'awards' => $this->object(array_fill_keys(['first', 'kenny', 'maxKd', 'minKd', 'comeback', 'survivor', 'loyal', 'streak', 'rollerCoaster'], $leader)),
            'matches' => $this->array($this->object(['eventId' => $int, 'title' => $text, 'date' => $date, 'roundsWon' => $int, 'roundsLost' => $int])),
        ]), query: $overviewQuery);
        foreach (['users', 'squads', 'teams'] as $scope) {
            $counts = array_fill_keys(['eligibleEvents', 'responses', 'confirmed', 'declined', 'appearances', 'calledSlots', 'playedSlots', 'frags',
                'deaths', 'fragDifference', 'minimumMatches', 'playersWithStats'], $int);
            $ratios = array_fill_keys(['confirmationRatio', 'participationRatio', 'fragDeathRatio'], $number);
            $paths["/stats/$scope/{id}"]['get'] = $this->op('Read aggregate statistics for finished matches', $this->object($counts + $ratios + $balance + [
                'scope' => $text, 'id' => $int,
                'ranking' => $this->array($this->object(['userId' => $int, 'username' => $text, 'frags' => $int, 'deaths' => $int, 'difference' => $int,
                    'ratio' => $number, 'ratioInfinite' => $bool, 'appearances' => $int, 'mvps' => $int, 'rounds' => $int, 'kpr' => $number, 'dpr' => $number])),
                'matches' => $this->array($this->object(['eventId' => $int, 'title' => $text, 'date' => $date, 'type' => $type, 'roundsWon' => $int,
                    'roundsLost' => $int, 'opponent' => $text, 'rivalKey' => $text, 'map' => $text, 'teamName' => $nullableText, 'squadName' => $nullableText, 'mvp' => $nullableText])),
                'evolution' => $this->array($this->object($point)),
                'comparisonEvolution' => $this->array($this->object($point)),
                'comparisonPlayers' => $this->array($this->object(['userId' => $int, 'name' => $text])),
                'teamEvolution' => $this->array($this->object(['eventId' => $int, 'date' => $date, 'winRatio' => $number, 'roundDifference' => $int])),
                'maps' => $this->array($this->object($group + ['game' => $nullableText, 'king' => ['anyOf' => [$leader, ['type' => 'null']]]])),
                'rivals' => $this->array($this->object($group)),
                'synergies' => $this->array($this->object($balance + ['key' => $text, 'size' => $int, 'names' => $this->array($text)])),
                'halves' => $this->object(['first' => $partial, 'second' => $partial]),
                'sides' => $this->object(['CT' => $partial, 'TT' => $partial]),
                'startingSides' => $this->object(array_fill_keys(['CT', 'TT'], $this->object($balance))),
                'awards' => $this->object(array_fill_keys(['first', 'kenny', 'maxKd', 'minKd', 'comeback', 'survivor', 'loyal', 'streak', 'rollerCoaster'], $leader)),
            ]), query: $dates + ['type' => $type, 'squadId' => $int, 'teamId' => $int, 'gameId' => $int, 'mode' => $this->enum(['official', 'pcw', 'all']),
                'minimumPercent' => $int + ['minimum' => 0, 'maximum' => 100, 'default' => 30], 'compareUserId' => $int]);
        }
        foreach ($paths as $path => &$methods) {
            preg_match_all('/\{(\w+)\}/', $path, $matches);
            foreach ($methods as &$method) {
                foreach ($matches[1] as $parameter) {
                    $method['parameters'][] = [
                        'name' => $parameter, 'in' => 'path', 'required' => true,
                        'schema' => $parameter === 'userToken' ? $text + ['pattern' => '^[a-f0-9]{64}$'] : $int,
                    ];
                }
            }
            unset($method);
        }
        unset($methods);

        foreach ($paths as $path => &$methods) {
            foreach ($methods as $method => &$operation) {
                if (!in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                    continue;
                }
                $operation['tags'] = [$this->featureTag($path)];
            }
            unset($operation);
        }
        unset($methods);

        return new JsonResponse([
            'openapi' => '3.1.0',
            'info' => ['title' => 'evolWars API', 'version' => '3.0.0', 'description' => 'Dates use ISO 8601 with an explicit time zone and up to six fractional second digits. Ranges include their start and exclude their end.'],
            'servers' => [['url' => '/api']],
            'security' => [['bearer' => []]],
            'paths' => $paths,
            'tags' => array_map(static fn (string $name): array => ['name' => $name], ['Auth', 'Users', 'Teams', 'Squads', 'Eventos', 'Announcements', 'Catalog', 'Appearance', 'Calendar', 'evolStats', 'Documentation']),
            'components' => [
                'securitySchemes' => ['bearer' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT']],
                'schemas' => [
                    'User' => $user,
                    'Profile' => $profile,
                    'GameAccount' => $gameAccount,
                    'CatalogEntry' => $entry,
                    'Membership' => $membership,
                    'Event' => $shapes['events'][0],
                    'Team' => $shapes['teams'][0],
                    'Squad' => $shapes['squads'][0],
                    'Announcement' => $shapes['announcements'][0],
                ],
            ],
        ]);
    }

    private function featureTag(string $path): string
    {
        return match (true) {
            str_starts_with($path, '/auth/') => 'Auth',
            str_starts_with($path, '/users') => 'Users',
            str_starts_with($path, '/teams') => 'Teams',
            str_starts_with($path, '/squads') => 'Squads',
            str_starts_with($path, '/events'), str_starts_with($path, '/games') => 'Eventos',
            str_starts_with($path, '/announcements') => 'Announcements',
            str_starts_with($path, '/catalog') => 'Catalog',
            str_starts_with($path, '/appearance') => 'Appearance',
            str_starts_with($path, '/calendar') => 'Calendar',
            str_starts_with($path, '/stats') => 'evolStats',
            default => 'Documentation',
        };
    }

    /** Build the writable user schema with explicit PATCH clearing and collection replacement semantics. */
    private function userInput(array $user, array $gameAccount, array $text): array
    {
        $properties = array_diff_key($user['properties'], ['id' => true, 'hasPassword' => true]);
        foreach (['firstName', 'lastName', 'secondSurname', 'birthDate', 'address', 'province', 'phone', 'website', 'steamId', 'description', 'postalCode', 'countryId', 'provinceId', 'localityId'] as $field) {
            $properties[$field]['description'] = 'Omit to keep the current value; send null to clear it.';
        }
        $properties['gameAccounts'] = $this->array($gameAccount) + [
            'description' => 'If omitted, existing accounts are retained. If present, this list replaces the complete collection; send every account to keep.',
        ];
        $properties['settings']['description'] = 'Supplied settings keys merge into existing preferences. Omitted keys are retained; set headerBackgroundId to null to clear the selected background.';
        $properties['password'] = $text + ['writeOnly' => true, 'minLength' => 12, 'maxLength' => 72];
        $properties['currentPassword'] = $text + ['writeOnly' => true];
        $properties['googleSubject'] = ['type' => ['string', 'null']];

        return $properties;
    }

    private function pagination(): array
    {
        return ['page' => self::INT + ['minimum' => 1, 'default' => 1], 'limit' => [
            'name' => 'limit', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'enum' => [10, 20, 50, 100], 'default' => 10],
            'description' => 'Number of records per page. Supported values are 10, 20, 50, and 100.',
        ]];
    }

    private function page(array $schema): array
    {
        return $this->object(['items' => $this->array($schema), 'page' => self::INT, 'limit' => self::INT, 'total' => self::INT, 'pages' => self::INT]);
    }

    private function array(array $items): array
    {
        return ['type' => 'array', 'items' => $items];
    }

    private function object(array $properties, array $required = []): array
    {
        return ['type' => 'object', 'properties' => $properties] + ($required ? ['required' => $required] : []);
    }

    private function enum(array $values): array
    {
        return self::TEXT + ['enum' => $values];
    }

    private function op(string $summary, ?array $output = null, ?array $input = null, int $code = 200, array $query = [], bool $public = false, string $mime = self::JSON): array
    {
        $operation = [
            'summary' => $summary,
            'parameters' => [],
            'responses' => [
                $code => ['description' => 'Operation completed successfully'] + ($output ? ['content' => [$mime => ['schema' => $output]]] : []),
                400 => ['description' => 'Invalid query parameters or request body'],
                401 => ['description' => 'Authentication required'], 403 => ['description' => 'Insufficient permissions'],
                404 => ['description' => 'Resource not found'], 409 => ['description' => 'Resource state conflict'],
            ],
        ];
        if ($public) {
            $operation['security'] = [];
        }
        if ($input) {
            $operation['requestBody'] = ['required' => true, 'content' => [self::JSON => ['schema' => $input]]];
        }
        foreach ($query as $name => $schema) {
            $operation['parameters'][] = ['name' => $name, 'in' => 'query', 'schema' => $schema];
        }

        return $operation;
    }
}
