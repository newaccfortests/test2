<?php
class Data
{
    private static ?array $cache = null;
    private static string $file = __DIR__ . '/data.json';

    private static function &data(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        if (!file_exists(self::$file)) {
            self::$cache = [
                'deals' => [
                    ['id' => 1, 'name' => 'Хотят люстру',     'amount' => 4000],
                    ['id' => 2, 'name' => 'Хотят светильник', 'amount' => 2500],
                    ['id' => 3, 'name' => 'Пока думают',      'amount' => null],
                ],
                'contacts' => [
                    ['id' => 1, 'first_name' => 'Иван',     'last_name' => 'Петров'],
                    ['id' => 2, 'first_name' => 'Наталья', 'last_name' => 'Сидорова'],
                    ['id' => 3, 'first_name' => 'Василий', 'last_name' => 'Иванов'],
                ],
                'links' => [[1, 1], [2, 2], [3, 3]],
                '_seq'  => ['deals' => 3, 'contacts' => 3],
            ];
            self::save();
        } else {
            $raw = file_get_contents(self::$file);
            self::$cache = json_decode($raw, true)
                ?: ['deals' => [], 'contacts' => [], 'links' => [], '_seq' => ['deals' => 0, 'contacts' => 0]];
        }

        return self::$cache;
    }

    private static function save(): void
    {
        file_put_contents(
            self::$file,
            json_encode(self::$cache, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    private static function nextId(string $smthig): int
    {
        $d =& self::data();
        $d['_seq'][$smthig] = (int)($d['_seq'][$smthig] ?? 0) + 1;
        return $d['_seq'][$smthig];
    }

    public static function dealsList(): array
    {
        $arr = self::data()['deals'];
        usort($arr, fn($a, $b) => $b['id'] <=> $a['id']);
        return $arr;
    }

    public static function dealGet(int $id): ?array
    {
        $d = self::data();

        foreach ($d['deals'] as $row) {
            if ($row['id'] === $id) {
                $row['contacts'] = self::contactsForDeal($id);
                return $row;
            }
        }

        return null;
    }

    public static function dealSave(array $in): int
    {
        if (trim($in['name'] ?? '') === '') {
            throw new RuntimeException('Наименование обязательно');
        }

        $d =& self::data();

        if (!empty($in['id'])) {
            foreach ($d['deals'] as &$row) {
                if ($row['id'] == (int)$in['id']) {
                    $row['name']   = $in['name'];
                    $row['amount'] = ($in['amount'] !== '') ? (float)$in['amount'] : null;
                    break;
                }
            }
            $id = (int)$in['id'];
        } else {
            $id = self::nextId('deals');
            $d['deals'][] = [
                'id'     => $id,
                'name'   => $in['name'],
                'amount' => ($in['amount'] !== '') ? (float)$in['amount'] : null,
            ];
        }

        if (isset($in['contact_ids']) && is_array($in['contact_ids'])) {
            self::setDealContacts($id, array_map('intval', $in['contact_ids']));
        }

        self::save();
        return $id;
    }

    public static function dealDelete(int $id): void
    {
        $d =& self::data();

        $d['deals'] = array_values(array_filter(
            $d['deals'],
            fn($r) => $r['id'] != $id
        ));

        $d['links'] = array_values(array_filter(
            $d['links'],
            fn($L) => $L[0] != $id
        ));

        self::save();
    }

    public static function contactsList(): array
    {
        $arr = self::data()['contacts'];
        usort($arr, fn($a, $b) => $b['id'] <=> $a['id']);
        return $arr;
    }

    public static function contactGet(int $id): ?array
    {
        $d = self::data();

        foreach ($d['contacts'] as $row) {
            if ($row['id'] === $id) {
                $row['deals'] = self::dealsForContact($id);
                return $row;
            }
        }

        return null;
    }

    public static function contactSave(array $in): int
    {
        if (trim($in['first_name'] ?? '') === '') {
            throw new RuntimeException('Имя обязательно');
        }

        $d =& self::data();

        if (!empty($in['id'])) {
            foreach ($d['contacts'] as &$row) {
                if ($row['id'] == (int)$in['id']) {
                    $row['first_name'] = $in['first_name'];
                    $row['last_name']  = ($in['last_name'] !== '') ? $in['last_name'] : null;
                    break;
                }
            }
            $id = (int)$in['id'];
        } else {
            $id = self::nextId('contacts');
            $d['contacts'][] = [
                'id'         => $id,
                'first_name' => $in['first_name'],
                'last_name'  => ($in['last_name'] !== '') ? $in['last_name'] : null,
            ];
        }

        if (isset($in['deal_ids']) && is_array($in['deal_ids'])) {
            self::setContactDeals($id, array_map('intval', $in['deal_ids']));
        }

        self::save();
        return $id;
    }

    public static function contactDelete(int $id): void
    {
        $d =& self::data();

        $d['contacts'] = array_values(array_filter(
            $d['contacts'],
            fn($r) => $r['id'] != $id
        ));

        $d['links'] = array_values(array_filter(
            $d['links'],
            fn($L) => $L[1] != $id
        ));

        self::save();
    }

    private static function contactsForDeal(int $deal_id): array
    {
        $d = self::data();

        $ids = array_map(
            fn($L) => $L[1],
            array_filter($d['links'], fn($L) => $L[0] == $deal_id)
        );

        return array_values(array_filter(
            $d['contacts'],
            fn($c) => in_array($c['id'], $ids, true)
        ));
    }

    private static function dealsForContact(int $contact_id): array
    {
        $d = self::data();

        $ids = array_map(
            fn($L) => $L[0],
            array_filter($d['links'], fn($L) => $L[1] == $contact_id)
        );

        return array_values(array_filter(
            $d['deals'],
            fn($a) => in_array($a['id'], $ids, true)
        ));
    }

    private static function setDealContacts(int $deal_id, array $contact_ids): void
    {
        $d =& self::data();

        $d['links'] = array_values(array_filter(
            $d['links'],
            fn($L) => $L[0] != $deal_id
        ));

        $contact_ids = array_values(array_unique($contact_ids));

        foreach ($contact_ids as $cid) {
            $d['links'][] = [$deal_id, $cid];
        }
    }

    private static function setContactDeals(int $contact_id, array $deal_ids): void
    {
        $d =& self::data();

        $d['links'] = array_values(array_filter(
            $d['links'],
            fn($L) => $L[1] != $contact_id
        ));

        $deal_ids = array_values(array_unique($deal_ids));

        foreach ($deal_ids as $did) {
            $d['links'][] = [$did, $contact_id];
        }
    }
}
