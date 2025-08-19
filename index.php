<?php
require_once __DIR__ . '/storage_file.php';

function h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function u(array $overrides = []): string
{
    $base = strtok($_SERVER['REQUEST_URI'], '?');
    $query = array_merge($_GET, $overrides);
    return $base . (count($query) ? '?' . http_build_query($query) : '');
}

$kind   = $_GET['kind']   ?? 'deals';
$action = $_GET['action'] ?? '';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kind = $_POST['kind'] ?? $kind;
    $act  = $_POST['action'] ?? '';

    if ($kind === 'deals') {
        if ($act === 'save') {
            $newId = Data::dealSave([
                'id'          => $_POST['id'] !== '' ? (int)$_POST['id'] : null,
                'name'        => $_POST['name'] ?? '',
                'amount'      => $_POST['amount'] ?? '',
                'contact_ids' => $_POST['contact_ids'] ?? [],
            ]);
            header('Location: ' . u(['kind' => 'deals', 'id' => $newId, 'action' => null]));
            exit;
        }
        if ($act === 'delete') {
            Data::dealDelete((int)$_POST['id']);
            header('Location: ' . u(['kind' => 'deals', 'id' => null, 'action' => null]));
            exit;
        }
    } else {
        if ($act === 'save') {
            $newId = Data::contactSave([
                'id'         => $_POST['id'] !== '' ? (int)$_POST['id'] : null,
                'first_name' => $_POST['first_name'] ?? '',
                'last_name'  => $_POST['last_name'] ?? '',
                'deal_ids'   => $_POST['deal_ids'] ?? [],
            ]);
            header('Location: ' . u(['kind' => 'contacts', 'id' => $newId, 'action' => null]));
            exit;
        }
        if ($act === 'delete') {
            Data::contactDelete((int)$_POST['id']);
            header('Location: ' . u(['kind' => 'contacts', 'id' => null, 'action' => null]));
            exit;
        }
    }
}

function pairs_table(array $rows): string
{
    if (!$rows) {
        return '<table><tr><td class="muted">Нет данных</td></tr></table>';
    }

    $body = array_map(
        fn($r) => '<tr><td>' . h($r[0]) . '</td><td>' . h($r[1]) . '</td></tr>',
        $rows
    );

    return '<table><thead><tr><th>Название</th><th>Значение</th></tr></thead><tbody>' .
           implode('', $body) .
           '</tbody></table>';
}

function checkbox_list(array $items, array $selected, string $name, callable $label): string
{
    $selectedMap = array_flip($selected);
    $out = '';

    foreach ($items as $it) {
        $checked = isset($selectedMap[$it['id']]) ? ' checked' : '';
        $out .= '<label class="check">'
              . '<input type="checkbox" name="' . h($name) . '[]" value="' . (int)$it['id'] . '"' . $checked . '>'
              . ' ' . h($label($it))
              . '</label>';
    }

    return $out ?: '<div class="muted">Список пуст</div>';
}

$items = $kind === 'deals' ? Data::dealsList() : Data::contactsList();
$selected = $id ? ($kind === 'deals' ? Data::dealGet($id) : Data::contactGet($id)) : null;
$isCreate = ($action === 'create');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Сделки и Контакты</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <header>Сделки и Контакты</header>

  <div class="grid">
    <div class="card menu">
      <h3>Меню</h3>

      <a
        class="btn <?= $kind === 'deals' ? 'act' : '' ?>"
        href="<?= h(u(['kind' => 'deals', 'id' => null, 'action' => null])) ?>"
      >Сделки</a>

      <a
        class="btn <?= $kind === 'contacts' ? 'act' : '' ?>"
        href="<?= h(u(['kind' => 'contacts', 'id' => null, 'action' => null])) ?>"
      >Контакты</a>

    </div>

    <div class="card">
      <div class="toolbar">
        <a class="btn-ghost" href="<?= h(u(['action' => 'create', 'id' => null])) ?>">Создать</a>
        <div class="muted">Элементов: <?= count($items) ?></div>
      </div>

      <div class="list">
        <?php foreach ($items as $it): ?>
          <?php
            if ($kind === 'deals') {
                $title = $it['name'];
                $sub = $it['amount'] !== null ? 'Сумма: ' . $it['amount'] : '';
            } else {
                $title = trim($it['first_name'] . ' ' . ($it['last_name'] ?? ''));
                $sub = 'id: ' . $it['id'];
            }
          ?>
          <a
            class="row <?= ($id && $id === $it['id']) ? 'sel' : '' ?>"
            href="<?= h(u(['id' => $it['id'], 'action' => null])) ?>"
          >
            <div><?= h($title) ?></div>
            <div class="muted"><?= h($sub) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card">
      <h3>Содержимое</h3>

      <?php if ($isCreate && $kind === 'deals'): ?>
        <?php $allC = Data::contactsList(); ?>

        <form method="post">
          <input type="hidden" name="kind" value="deals" />
          <input type="hidden" name="action" value="save" />

          <div class="grid2">
            <div>
              <div class="label">Наименование*</div>
              <input name="name" required />
            </div>
            <div>
              <div class="label">Сумма</div>
              <input name="amount" type="number" step="0.01" />
            </div>
          </div>

          <div class="label mt">Контакты</div>
          <div class="box">
            <?= checkbox_list($allC, [], 'contact_ids', fn($c) => trim($c['first_name'] . ' ' . ($c['last_name'] ?? ''))) ?>
          </div>

          <div class="actions">
            <button class="primary">Сохранить</button>
          </div>
        </form>

      <?php elseif ($isCreate && $kind === 'contacts'): ?>
        <?php $allD = Data::dealsList(); ?>

        <form method="post">
          <input type="hidden" name="kind" value="contacts" />
          <input type="hidden" name="action" value="save" />

          <div class="grid2">
            <div>
              <div class="label">Имя*</div>
              <input name="first_name" required />
            </div>
            <div>
              <div class="label">Фамилия</div>
              <input name="last_name" />
            </div>
          </div>

          <div class="label mt">Сделки</div>
          <div class="box">
            <?= checkbox_list($allD, [], 'deal_ids', fn($d) => $d['name']) ?>
          </div>

          <div class="actions">
            <button class="primary">Сохранить</button>
          </div>
        </form>

      <?php elseif ($selected && $kind === 'deals'): ?>
        <?php
          $allC   = Data::contactsList();
          $selIds = array_map(fn($x) => $x['id'], $selected['contacts'] ?? []);
        ?>

        <form method="post">
          <input type="hidden" name="kind" value="deals" />
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>" />

          <div class="grid2">
            <div>
              <div class="label">Наименование*</div>
              <input name="name" required value="<?= h($selected['name']) ?>" />
            </div>
            <div>
              <div class="label">Сумма</div>
              <input name="amount" type="number" step="0.01" value="<?= h($selected['amount'] ?? '') ?>" />
            </div>
          </div>

          <div class="label mt">Контакты</div>
          <div class="box">
            <?= checkbox_list($allC, $selIds, 'contact_ids', fn($c) => trim($c['first_name'] . ' ' . ($c['last_name'] ?? ''))) ?>
          </div>

          <div class="actions">
            <button class="primary">Сохранить</button>
            <button class="danger" name="action" value="delete">Удалить</button>
          </div>
        </form>

        <div class="label mt">Связи</div>
        <?= pairs_table(
            array_map(
                fn($c) => ['id контакта: ' . $c['id'], trim($c['first_name'] . ' ' . ($c['last_name'] ?? ''))],
                $selected['contacts'] ?? []
            )
        ) ?>

      <?php elseif ($selected && $kind === 'contacts'): ?>
        <?php
          $allD   = Data::dealsList();
          $selIds = array_map(fn($x) => $x['id'], $selected['deals'] ?? []);
        ?>

        <form method="post">
          <input type="hidden" name="kind" value="contacts" />
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>" />

          <div class="grid2">
            <div>
              <div class="label">Имя*</div>
              <input name="first_name" required value="<?= h($selected['first_name']) ?>" />
            </div>
            <div>
              <div class="label">Фамилия</div>
              <input name="last_name" value="<?= h($selected['last_name'] ?? '') ?>" />
            </div>
          </div>

          <div class="label mt">Сделки</div>
          <div class="box">
            <?= checkbox_list($allD, $selIds, 'deal_ids', fn($d) => $d['name']) ?>
          </div>

          <div class="actions">
            <button class="primary">Сохранить</button>
            <button class="danger" name="action" value="delete">Удалить</button>
          </div>
        </form>

        <div class="label mt">Связи</div>
        <?= pairs_table(
            array_map(
                fn($d) => ['id сделки: ' . $d['id'], $d['name']],
                $selected['deals'] ?? []
            )
        ) ?>

      <?php else: ?>
        <div class="muted">Выбери элемент в списке или создай новый</div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
