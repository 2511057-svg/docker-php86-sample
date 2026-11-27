<?php
session_start();

function newGame(): array
{
    $digits = range(0, 9);
    shuffle($digits);

    return [
        'answer' => implode('', array_slice($digits, 0, 4)),
        'history' => [],
        'won' => false,
    ];
}

$_SESSION['hit_and_blow'] ??= newGame();
$game = &$_SESSION['hit_and_blow'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['restart'])) {
        $game = newGame();
    } elseif (!$game['won'] && count($game['history']) < 10) {
        $guess = $_POST['guess'] ?? '';

        if (!is_string($guess) || !preg_match('/^[0-9]{4}$/D', $guess)
            || count(array_unique(str_split($guess))) !== 4) {
            $game['error'] = '重複しない半角数字を4つ入力してください。';
        } else {
            $answer = $game['answer'];
            $hit = 0;

            for ($i = 0; $i < 4; $i++) {
                if ($guess[$i] === $answer[$i]) {
                    $hit++;
                }
            }

            $matched = count(array_intersect(str_split($guess), str_split($answer)));
            $game['history'][] = [$guess, $hit, $matched - $hit];
            $game['won'] = ($hit === 4);
        }
    }

    header('Location: hit-and-blow.php', true, 303);
    exit;
}

$turn = count($game['history']);
$finished = $game['won'] || $turn >= 10;
$error = $game['error'] ?? '';
unset($game['error']);
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hit &amp; Blow</title>
    <style>
        body { max-width: 36rem; margin: 3rem auto; padding: 0 1rem;
               font-family: sans-serif; line-height: 1.7; color: #18352d; }
        input, button { font: inherit; padding: .4rem .7rem; }
        input { width: 6rem; letter-spacing: .2em; }
        table { width: 100%; margin: 1rem 0; border-collapse: collapse; text-align: center; }
        th, td { padding: .35rem; border-bottom: 1px solid #ccc; }
        .error { color: #a02020; }
    </style>
</head>
<body>
    <h1>Hit &amp; Blow</h1>
    <p>異なる4つの数字を10回以内に当てよう。先頭に0も使えます。<br>
       <b>Hit</b> は数字と位置が一致、<b>Blow</b> は数字だけ一致です。</p>

    <?php if ($finished): ?>
        <h2><?= $game['won'] ? "{$turn}回目で正解！" : 'ゲーム終了' ?></h2>
        <p>答えは <b><?= $game['answer'] ?></b> でした。</p>
    <?php else: ?>
        <form method="post">
            <label for="guess"><?= $turn + 1 ?>回目の予想</label>
            <input id="guess" name="guess" type="text" inputmode="numeric"
                   pattern="[0-9]{4}" maxlength="4" placeholder="0123"
                   autocomplete="off" required autofocus>
            <button type="submit">判定する</button>
        </form>
        <?php if ($error !== ''): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($game['history']): ?>
        <table>
            <thead><tr><th>回</th><th>予想</th><th>Hit</th><th>Blow</th></tr></thead>
            <tbody>
            <?php foreach ($game['history'] as $i => [$guess, $hit, $blow]): ?>
                <tr>
                    <td><?= $i + 1 ?></td><td><?= $guess ?></td>
                    <td><?= $hit ?></td><td><?= $blow ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <form method="post">
        <button type="submit" name="restart" value="1">新しいゲーム</button>
    </form>
</body>
</html>
