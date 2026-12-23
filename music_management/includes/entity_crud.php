<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_auth();
$entities = require __DIR__ . '/entities.php';
$entity = $entities[$entityKey] ?? null;
if (!$entity || !in_array($action, ['list', 'add', 'edit', 'delete'], true)) {
    http_response_code(404);
    exit('Page not found.');
}

$base = $entityKey;
$errors = [];
$record = [];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($action === 'edit' || $action === 'delete') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        http_response_code(400);
        exit('A valid record ID is required.');
    }
}

if ($action === 'delete') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Use the delete form to remove a record.');
    }
    verify_csrf();
    try {
        $statement = $pdo->prepare("DELETE FROM {$entity['table']} WHERE {$entity['pk']} = ?");
        $statement->execute([$id]);
        flash('success', $statement->rowCount() ? ucfirst($entity['singular']) . ' deleted.' : 'Record was already removed.');
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            flash('error', 'Could not delete this record because it is referenced by other data.');
        } else {
            throw $exception;
        }
    }
    redirect($base . '/index.php');
}

if ($action === 'edit') {
    $statement = $pdo->prepare("SELECT * FROM {$entity['table']} WHERE {$entity['pk']} = ?");
    $statement->execute([$id]);
    $record = $statement->fetch();
    if (!$record) {
        http_response_code(404);
        exit('Record not found.');
    }
}

if (in_array($action, ['add', 'edit'], true) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = [];
    foreach ($entity['fields'] as $field) {
        $name = $field['name'];
        $value = trim((string) ($_POST[$name] ?? ''));
        if ($field['type'] === 'password' && $action === 'edit' && $value === '') {
            continue;
        }
        if ($value === '' && !empty($field['required'])) {
            $errors[] = $field['label'] . ' is required.';
            continue;
        }
        if ($value === '') {
            $values[$name] = null;
            continue;
        }
        if (isset($field['maxlength']) && strlen($value) > $field['maxlength']) {
            $errors[] = $field['label'] . ' is too long.';
            continue;
        }
        if ($field['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
            continue;
        }
        if ($field['type'] === 'tel' && !preg_match('/^[0-9+(). -]{7,30}$/', $value)) {
            $errors[] = 'Enter a valid phone number.';
            continue;
        }
        if ($field['type'] === 'password') {
            if (strlen($value) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
                continue;
            }
            $values[$field['storage']] = password_hash($value, PASSWORD_DEFAULT);
        } elseif ($field['type'] === 'number') {
            $number = filter_var($value, FILTER_VALIDATE_INT);
            if ($number === false || $number < ($field['min'] ?? 0)) {
                $errors[] = $field['label'] . ' must be a whole number of at least ' . ($field['min'] ?? 0) . '.';
                continue;
            }
            $values[$name] = $number;
        } elseif ($field['type'] === 'date') {
            $date = DateTime::createFromFormat('Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value) {
                $errors[] = 'Enter a valid date.';
                continue;
            }
            $values[$name] = $value;
        } elseif ($field['type'] === 'select') {
            $options = $pdo->query($field['options_sql'])->fetchAll(PDO::FETCH_COLUMN, 0);
            if (!in_array((int) $value, array_map('intval', $options), true)) {
                $errors[] = 'Select a valid ' . strtolower($field['label']) . '.';
                continue;
            }
            $values[$name] = (int) $value;
        } else {
            $values[$name] = $value;
        }
    }

    if (!$errors) {
        try {
            if ($action === 'add') {
                $columns = array_keys($values);
                $sql = 'INSERT INTO ' . $entity['table'] . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($values));
                flash('success', ucfirst($entity['singular']) . ' added.');
            } else {
                if (!$values) {
                    $errors[] = 'Provide a field to update.';
                } else {
                    $assignments = array_map(static fn(string $column): string => $column . ' = ?', array_keys($values));
                    $statement = $pdo->prepare('UPDATE ' . $entity['table'] . ' SET ' . implode(', ', $assignments) . ' WHERE ' . $entity['pk'] . ' = ?');
                    $statement->execute([...array_values($values), $id]);
                    flash('success', ucfirst($entity['singular']) . ' updated.');
                }
            }
            if (!$errors) {
                redirect($base . '/index.php');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = $entityKey === 'users'
                    ? 'That email address is already in use.'
                    : 'The record could not be saved because a related record no longer exists.';
            } else {
                throw $exception;
            }
        }
    }
    $record = array_merge($record, $_POST);
}

if ($action === 'list') {
    $search = trim((string) ($_GET['q'] ?? ''));
    $sql = $entity['list_sql'];
    $parameters = [];
    if ($search !== '') {
        $sql .= ' WHERE ' . implode(' OR ', array_map(static fn(string $column): string => $column . ' LIKE ?', $entity['search']));
        $parameters = array_fill(0, count($entity['search']), '%' . $search . '%');
    }
    $sql .= ' ORDER BY ' . $entity['pk'] . ' DESC';
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);
    $rows = $statement->fetchAll();
    render_header($entity['title']);
    ?>
    <section class="page-actions">
        <h2><?= number_format(count($rows)) ?> <?= e(strtolower($entity['title'])) ?><?= $search === '' ? '' : ' found' ?></h2>
        <div class="toolbar">
            <form class="search-form" method="get" action="<?= e(url($base . '/index.php')) ?>">
                <input name="q" type="search" value="<?= e($search) ?>" placeholder="Search <?= e(strtolower($entity['title'])) ?>..." aria-label="Search <?= e(strtolower($entity['title'])) ?>">
                <button class="button button-secondary" type="submit">Search</button>
            </form>
            <a class="button button-primary" href="<?= e(url($base . '/add.php')) ?>">＋ Add <?= e($entity['singular']) ?></a>
        </div>
    </section>
    <section class="panel panel-table"><div class="table-wrap"><table><thead><tr>
        <?php foreach ($entity['columns'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th>Actions</th>
    </tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr>
        <?php foreach ($entity['columns'] as $column => $label): ?><td><?= e($column === 'duration' ? format_duration((int) $row[$column]) : ($row[$column] ?? '—')) ?></td><?php endforeach; ?>
        <td><div class="actions"><a class="button button-secondary button-small" href="<?= e(url($base . '/edit.php?id=' . (int) $row[$entity['pk']])) ?>">Edit</a><form method="post" action="<?= e(url($base . '/delete.php?id=' . (int) $row[$entity['pk']])) ?>" data-confirm="Delete this <?= e($entity['singular']) ?>? Related data may also be removed."><?= csrf_field() ?><button class="button button-danger button-small" type="submit">Delete</button></form></div></td>
    </tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="<?= count($entity['columns']) + 1 ?>" class="muted"><?= $search === '' ? 'No records yet. Add the first ' . e($entity['singular']) . ' to get started.' : 'No matching records.' ?></td></tr><?php endif; ?>
    </tbody></table></div></section>
    <?php
    render_footer();
    exit;
}

$title = ($action === 'add' ? 'Add ' : 'Edit ') . ucfirst($entity['singular']);
foreach ($entity['fields'] as &$field) {
    if (isset($field['options_sql'])) {
        $field['options'] = $pdo->query($field['options_sql'])->fetchAll();
    }
}
unset($field);
render_header($title);
?>
<section class="panel form-panel">
    <p class="form-note">Fields marked as required must be completed.</p>
    <?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" data-validate>
        <?= csrf_field() ?>
        <div class="form-grid">
        <?php foreach ($entity['fields'] as $field):
            $name = $field['name'];
            $value = $record[$name] ?? '';
            if ($field['type'] === 'password') {
                $value = '';
            }
        ?>
            <label class="<?= count($entity['fields']) % 2 === 1 ? 'full' : '' ?>">
                <?= e($field['label']) ?><?= empty($field['required']) ? ' (optional)' : '' ?>
                <?php if ($field['type'] === 'select'): ?>
                    <select name="<?= e($name) ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
                        <option value="">Select <?= e(strtolower($field['label'])) ?></option>
                        <?php foreach ($field['options'] as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (string) ($record[$name] ?? '') === (string) $option['id'] ? 'selected' : '' ?>><?= e($option['label']) ?></option><?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input type="<?= e($field['type']) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>" <?= !empty($field['required']) && !($field['type'] === 'password' && $action === 'edit') ? 'required' : '' ?><?= isset($field['maxlength']) ? ' maxlength="' . (int) $field['maxlength'] . '"' : '' ?><?= isset($field['minlength']) ? ' minlength="' . (int) $field['minlength'] . '"' : '' ?><?= isset($field['min']) ? ' min="' . (int) $field['min'] . '"' : '' ?><?= !empty($field['data_duration']) ? ' data-duration' : '' ?><?= isset($field['placeholder']) ? ' placeholder="' . e($field['placeholder']) . '"' : '' ?><?= $field['type'] === 'password' && $action === 'edit' ? ' autocomplete="new-password" placeholder="Leave blank to keep current password"' : '' ?>>
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $action === 'add' ? 'Create ' . e($entity['singular']) : 'Save changes' ?></button><a class="button button-secondary" href="<?= e(url($base . '/index.php')) ?>">Cancel</a></div>
    </form>
</section>
<?php render_footer(); ?>
