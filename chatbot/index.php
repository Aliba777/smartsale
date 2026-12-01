<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// ════════════════════════════════════════════════════════
// AJAX обработчик
// ════════════════════════════════════════════════════════
$isChat = (($_POST['action'] ?? '') === 'chat')
    && !empty($_SERVER['HTTP_X_REQUESTED_WITH']);

if ($isChat) {
    header('Content-Type: application/json; charset=utf-8');

    $userMsg = trim($_POST['message'] ?? '');
    if ($userMsg === '') {
        echo json_encode(['reply' => '', 'products' => []]);
        exit;
    }

    // Ответ строится только по строкам products. Внешний LLM не вызывается,
    // чтобы консультант не мог назвать товар, которого нет в базе.
    $advice = catalogAdvisor($db, $userMsg);
    $aiText = $advice['reply'];
    $productIds = $advice['ids'];

    // ── 8. Загружаем карточки найденных товаров ──────────
    $products = [];
    if (!empty($productIds)) {
        $in = implode(',', array_fill(0, count($productIds), '?'));
        $stP = $db->prepare(
            "SELECT p.*, b.name AS brand_name
             FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.id IN ($in) AND p.is_active = 1 AND p.stock_qty > 0"
        );
        $stP->execute(array_values($productIds));
        $rows = $stP->fetchAll();

        // Сохраняем порядок из AI ответа
        $indexed = [];
        foreach ($rows as $r) $indexed[(int)$r['id']] = $r;
        foreach ($productIds as $pid) {
            if (isset($indexed[$pid])) $products[] = $indexed[$pid];
        }
    }

    // ── 9. Форматируем товары для JSON ──────────────────
    $productData = array_map(fn($p) => [
        'id'      => (int)$p['id'],
        'name'    => $p['name'],
        'brand'   => $p['brand_name'] ?? '',
        'price'   => number_format((float)$p['price'], 0, '.', ' ') . ' ₸',
        'oldPrice'=> $p['old_price'] ? number_format((float)$p['old_price'], 0, '.', ' ') . ' ₸' : '',
        'rating'  => (float)($p['avg_rating'] ?? 0),
        'reviews' => (int)($p['review_count'] ?? 0),
        'url'     => APP_URL . '/catalog/product.php?id=' . (int)$p['id'],
        'img'     => $p['image_main'] ? APP_URL . '/assets/images/products/' . $p['image_main'] : '',
    ], $products);

    echo json_encode([
        'reply'    => $aiText,
        'products' => $productData,
    ]);
    exit;
}

/**
 * Подбор только из таблицы products.
 * Возвращает текст и id найденных строк. Пустой список = такого товара нет.
 */
function catalogAdvisor(PDO $db, string $msg): array {
    $text = mb_strtolower(trim($msg));

    $catalog = $db->query(
        'SELECT p.id, p.name, p.price, p.short_desc, p.purchase_count, p.category_id,
                c.name AS category, b.name AS brand
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         LEFT JOIN brands b ON b.id = p.brand_id
         WHERE p.is_active = 1 AND p.stock_qty > 0'
    )->fetchAll();

    $categoryNames = [];
    foreach ($catalog as $row) {
        $categoryNames[(int)$row['category_id']] = $row['category'];
    }

    $budget = 0;
    if (preg_match('/(\d[\d\s]{2,8})\s*(?:тенге|тг|₸|теңге|kzt)/u', $text, $m)) {
        $budget = (int)preg_replace('/\s+/', '', $m[1]);
    } elseif (preg_match('/(?:до|бюджет\w*|под)\s*(\d[\d\s]{2,8})/u', $text, $m)) {
        $budget = (int)preg_replace('/\s+/', '', $m[1]);
    } elseif (preg_match('/(\d{5,7})/u', $text, $m)) {
        $budget = (int)$m[1];
    }

    $stop = [
        'хочу','хотел','хотела','купить','куплю','купи','мне','нужен','нужна','нужно','нужны',
        'есть','ли','вас','нас','пожалуйста','можно','покажи','покажите','предложи','предложите',
        'найди','ищу','товар','товары','что','какой','какая','какие','для','до','от','под',
        'бюджет','бюджетке','тенге','теңге','сәлем','привет','hello','қайырлы','салем',
        'бар','маған','керек','келеді','ұсын','ұсыныңыз','жақсы','алғым','келеді','магазин','дүкен',
    ];

    $tokens = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $needles = [];
    foreach ($tokens as $token) {
        if (preg_match('/^\d+$/', $token)) {
            continue;
        }
        if (in_array($token, $stop, true) || mb_strlen($token) < 3) {
            continue;
        }
        $stem = preg_replace('/(дами|дері|тары|тері|ның|нің|ды|ді|ты|ті|ға|ге|қа|ке|ны|ні|н|ами|ями|ов|ев|ей|ый|ий|ая|ое|ые|ых|ой|ем|ом|ах|ях|ам|ям|у|ю|а|я|ы|и|е)$/u', '', $token);
        $stem = $stem ?: $token;
        if (mb_strlen($stem) >= 3) {
            $needles[$stem] = true;
            $needles[$token] = true;
        }
    }

    // Слова запроса → категория. Бренды сюда не кладём: Samsung есть и в телефонах, и в ТВ.
    $categoryWords = [
        2  => ['смартфон','смартфон','телефон','айфон','iphone','ұялы','мобильн','phone'],
        3  => ['ноутбук','ноут','laptop','macbook','компьютер'],
        4  => ['наушник','құлаққап','колонк','аудио','airpods','гарнитур','дыбыс'],
        9  => ['телевизор','теледидар','oled','qled'],
        10 => ['планшет','ipad','tablet'],
        11 => ['пылесос','шаңсорғыш'],
        12 => ['кофе'],
        13 => ['кроссов','кеды'],
        6  => ['спорт','трениров'],
        7  => ['одежд','худи','киім','костюм'],
        8  => ['бритв','красот','шаш','фен'],
        1  => ['часы','часов','браслет','watch','airtag','сағат'],
    ];

    $forced = [];
    $haystack = ' ' . implode(' ', array_keys($needles)) . ' ' . $text . ' ';
    foreach ($categoryWords as $catId => $words) {
        foreach ($words as $word) {
            if (mb_strpos($haystack, $word) !== false) {
                $forced[$catId] = true;
            }
        }
    }
    if (preg_match('/(?:^|[^\p{L}])(?:тв|tv)(?:$|[^\p{L}])/u', $text)) {
        $forced[9] = true;
    }

    if ($needles === [] && $forced === [] && $budget === 0) {
        return [
            'reply' => 'Сәлем! Мен тек дүкен каталогындағы тауарларды ұсынамын. Мысалы: «хочу смартфон» немесе «хочу купить маску».',
            'ids'   => [],
        ];
    }

    $ranked = [];
    foreach ($catalog as $row) {
        if ($budget > 0 && (float)$row['price'] > $budget) {
            continue;
        }
        $score = 0;
        $name = mb_strtolower($row['name'] . ' ' . ($row['brand'] ?? '') . ' ' . ($row['category'] ?? '') . ' ' . ($row['short_desc'] ?? ''));
        if (isset($forced[(int)$row['category_id']])) {
            $score += 6;
        }
        foreach (array_keys($needles) as $needle) {
            if (mb_strpos($name, $needle) !== false) {
                $score += 4;
            }
        }
        if ($score > 0) {
            $row['score'] = $score;
            $ranked[] = $row;
        }
    }

    usort($ranked, function ($a, $b) {
        if ($a['score'] !== $b['score']) {
            return $b['score'] <=> $a['score'];
        }
        return ((int)$b['purchase_count']) <=> ((int)$a['purchase_count']);
    });

    $ids = [];
    foreach (array_slice($ranked, 0, 4) as $row) {
        $ids[] = (int)$row['id'];
    }

    try {
        $db->prepare(
            'INSERT INTO search_history (user_id, session_id, query, results) VALUES (?,?,?,?)'
        )->execute([
            isLoggedIn() ? (int)$_SESSION['user']['id'] : null,
            session_id() ?: null,
            mb_substr(trim($msg), 0, 255),
            count($ids),
        ]);
    } catch (Exception $e) {
        error_log('catalogAdvisor search_history: ' . $e->getMessage());
    }

    if ($ids === []) {
        $names = array_values(array_unique(array_filter($categoryNames)));
        $list = $names ? implode(', ', $names) : 'каталог бос';
        if ($budget > 0 && $forced !== []) {
            $money = number_format($budget, 0, '.', ' ');
            return [
                'reply' => "Мұндай тауар {$money} ₸ дейін каталогта жоқ. Басқа бюджет немесе санатты жазыңыз. Қазір бар санаттар: {$list}.",
                'ids'   => [],
            ];
        }
        return [
            'reply' => "Бізде мұндай тауар жоқ. Мен тек базадағы тауарларды ұсына аламын. Қазір бар санаттар: {$list}.",
            'ids'   => [],
        ];
    }

    $money = $budget > 0 ? ' ' . number_format($budget, 0, '.', ' ') . ' ₸ дейін' : '';
    return [
        'reply' => "Каталогтан{$money} мына тауарлар бар:",
        'ids'   => $ids,
    ];
}

// ════════════════════════════════════════════════════════
// HTML страница
// ════════════════════════════════════════════════════════
$pageTitle = 'AI-кеңесші — SmartSale AI';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding:28px 20px 48px">
  <div style="max-width:780px;margin:0 auto">

    <!-- Шапка чата -->
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;padding:20px 24px;background:var(--bg-white);border:1px solid var(--border);border-radius:var(--radius)">
      <div style="width:48px;height:48px;background:var(--blue);border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
      </div>
      <div>
        <div style="font-weight:700;font-size:1rem">SmartSale AI Кеңесші</div>
        <div style="font-size:13px;color:var(--text-muted)">
          Тек базадағы тауарларды ұсынады
        </div>
      </div>
    </div>

    <!-- Быстрые подсказки -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
      <span style="font-size:13px;color:var(--text-muted);align-self:center">Мысалдар:</span>
      <?php
      $hints = [
          'Хочу смартфон',
          'Хочу купить маску',
          'Ноутбук до 500000 ₸',
          'Наушники',
      ];
      foreach ($hints as $hint): ?>
        <button class="hint-btn" onclick="useHint(this)"><?= e($hint) ?></button>
      <?php endforeach; ?>
    </div>

    <!-- Окно чата -->
    <div id="chatWindow" style="background:var(--bg-white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;min-height:400px;max-height:520px;overflow-y:auto;display:flex;flex-direction:column;gap:14px;margin-bottom:12px">
      <!-- Приветствие -->
      <div class="ai-msg">
        <div class="ai-bubble">
          Сәлем! Мен тек каталогтағы тауарларды ұсынамын.<br>
          «Хочу смартфон» деп жазсаңыз — базадағы телефондарды көрсетемін.<br>
          «Хочу купить маску» деп жазсаңыз — мұндай тауар жоқ деп айтамын.
        </div>
      </div>
    </div>

    <!-- Форма ввода -->
    <form id="chatForm" onsubmit="sendMsg(event)" style="display:flex;gap:8px">
      <input type="text" id="chatInput"
             class="form-control"
             placeholder="Сұрағыңызды жазыңыз..."
             autocomplete="off"
             style="flex:1;height:44px">
      <button type="submit" class="btn btn-primary" style="height:44px;padding:0 20px" id="sendBtn">
        Жіберу
      </button>
    </form>

  </div>
</div>

<style>
.hint-btn {
  padding:5px 12px;border-radius:20px;border:1px solid var(--border-dark);
  background:var(--bg-white);font-size:12px;color:var(--text-muted);cursor:pointer;
  transition:all .15s;
}
.hint-btn:hover { border-color:var(--blue);color:var(--blue);background:var(--blue-light); }

.ai-msg  { display:flex;justify-content:flex-start; }
.usr-msg { display:flex;justify-content:flex-end; }

.ai-bubble {
  max-width:80%;padding:12px 16px;
  background:var(--bg);border:1px solid var(--border);
  border-radius:4px 12px 12px 12px;
  font-size:14px;line-height:1.65;
}
.usr-bubble {
  max-width:80%;padding:12px 16px;
  background:var(--blue);color:#fff;
  border-radius:12px 4px 12px 12px;
  font-size:14px;line-height:1.65;
}

/* Карточки товаров в чате */
.chat-products {
  display:grid;grid-template-columns:repeat(2,1fr);gap:10px;
  margin-top:12px;max-width:100%;
}
.chat-pcard {
  display:block;padding:10px 12px;
  background:var(--bg-white);border:1px solid var(--border);
  border-radius:var(--radius);text-decoration:none;
  transition:border-color .15s;
}
.chat-pcard:hover { border-color:var(--blue);text-decoration:none; }
.chat-pcard__brand { font-size:10px;color:var(--text-light);text-transform:uppercase;letter-spacing:.04em; }
.chat-pcard__name  { font-size:13px;font-weight:600;color:var(--text);line-height:1.3;margin:3px 0 5px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden; }
.chat-pcard__price { font-size:13px;font-weight:700;color:var(--blue); }
.chat-pcard__old   { font-size:11px;color:var(--text-light);text-decoration:line-through;margin-left:5px; }
.chat-pcard__stars { font-size:11px;color:var(--orange); }

/* Анимация набора */
.typing-dots { display:flex;gap:5px;align-items:center;padding:4px 0; }
.typing-dots span {
  width:8px;height:8px;background:var(--text-light);border-radius:50%;
  animation:td .9s infinite;
}
.typing-dots span:nth-child(2){animation-delay:.2s}
.typing-dots span:nth-child(3){animation-delay:.4s}
@keyframes td{0%,80%,100%{opacity:.2;transform:scale(.8)}40%{opacity:1;transform:scale(1)}}
</style>

<script>
const CHAT_URL   = '/smartsale/chatbot/index.php';
const chatWindow = document.getElementById('chatWindow');
let   chatHistory = [];   // {role, content}

function scrollBottom() {
  chatWindow.scrollTop = chatWindow.scrollHeight;
}

function addUserMsg(text) {
  const div = document.createElement('div');
  div.className = 'usr-msg';
  div.innerHTML = `<div class="usr-bubble">${escHtml(text)}</div>`;
  chatWindow.appendChild(div);
  scrollBottom();
}

function addAiMsg(text, products) {
  const div = document.createElement('div');
  div.className = 'ai-msg';

  let html = `<div class="ai-bubble">${escHtml(text).replace(/\n/g,'<br>')}`;

  if (products && products.length > 0) {
    html += `<div class="chat-products">`;
    products.forEach(p => {
      const stars = p.rating > 0 ? '★'.repeat(Math.round(p.rating)) + ` ${p.rating}` : '';
      const oldP  = p.oldPrice ? `<span class="chat-pcard__old">${p.oldPrice}</span>` : '';
      html += `
        <a href="${p.url}" class="chat-pcard" target="_blank">
          <div class="chat-pcard__brand">${escHtml(p.brand)}</div>
          <div class="chat-pcard__name">${escHtml(p.name)}</div>
          <div>
            <span class="chat-pcard__price">${p.price}</span>${oldP}
          </div>
          ${stars ? `<div class="chat-pcard__stars">${stars}</div>` : ''}
        </a>`;
    });
    html += `</div>`;
  }

  html += `</div>`;
  div.innerHTML = html;
  chatWindow.appendChild(div);
  scrollBottom();
}

function addTyping() {
  const div = document.createElement('div');
  div.className = 'ai-msg'; div.id = 'typing';
  div.innerHTML = '<div class="ai-bubble"><div class="typing-dots"><span></span><span></span><span></span></div></div>';
  chatWindow.appendChild(div);
  scrollBottom();
  return div;
}

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function sendMsg(e) {
  if (e) e.preventDefault();
  const input = document.getElementById('chatInput');
  const btn   = document.getElementById('sendBtn');
  const msg   = input.value.trim();
  if (!msg) return;

  input.value = '';
  addUserMsg(msg);

  // Добавляем в историю
  chatHistory.push({role:'user', content: msg});

  const typingEl = addTyping();
  btn.disabled   = true;
  btn.textContent = '...';

  const fd = new FormData();
  fd.append('action',  'chat');
  fd.append('message', msg);
  fd.append('history', JSON.stringify(chatHistory));

  fetch(CHAT_URL, {
    method:  'POST',
    body:    fd,
    headers: {'X-Requested-With': 'XMLHttpRequest'},
  })
  .then(r => r.json())
  .then(data => {
    typingEl.remove();
    const reply = data.reply || 'Қате болды, қайта жіберіңіз.';
    addAiMsg(reply, data.products || []);
    // Сохраняем ответ в историю
    chatHistory.push({role:'assistant', content: reply});
    // Не держим больше 10 пар
    if (chatHistory.length > 20) chatHistory = chatHistory.slice(-20);
  })
  .catch(() => {
    typingEl.remove();
    addAiMsg('Байланыс қатесі. Интернет байланысын тексеріңіз.', []);
  })
  .finally(() => {
    btn.disabled   = false;
    btn.textContent = 'Жіберу';
    input.focus();
  });
}

function useHint(btn) {
  document.getElementById('chatInput').value = btn.textContent;
  sendMsg(null);
}

// Enter отправляет
document.getElementById('chatInput').addEventListener('keydown', function(e) {
  if (e.key === 'Enter' && !e.shiftKey) sendMsg(e);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
