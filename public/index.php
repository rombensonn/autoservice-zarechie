<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/security-headers.php';
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/csrf.php';

$nonce = base64_encode(random_bytes(16));
zarechie_send_security_headers(false, $nonce);

$config = zarechie_config();
$token = zarechie_csrf_token();
$siteUrl = $config['app']['site_url'];
$phone = $config['business']['phone'];
$phoneHref = 'tel:' . preg_replace('/\D+/', '', $phone);
$mapUrl = 'https://yandex.ru/maps/org/zarechye/149816855284/';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render_lead_form(string $id, string $title, string $subtitle, string $token): string
{
    ob_start();
    ?>
    <form class="lead-form" id="<?= e($id) ?>" action="/api/lead.php" method="post" data-lead-form novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="page_url" value="">
      <input type="hidden" name="utm" value="">
      <label class="lead-form__trap" aria-hidden="true">
        Компания
        <input type="text" name="company_site" tabindex="-1" autocomplete="off">
      </label>

      <div class="lead-form__head">
        <p class="section-kicker">Заявка</p>
        <h2><?= e($title) ?></h2>
        <p><?= e($subtitle) ?></p>
      </div>

      <div class="field-grid">
        <label class="field">
          <span>Имя *</span>
          <input type="text" name="name" autocomplete="name" maxlength="70" required placeholder="Например, Алексей">
          <small data-error-for="name"></small>
        </label>

        <label class="field">
          <span>Телефон *</span>
          <input type="tel" name="phone" autocomplete="tel" inputmode="tel" maxlength="40" required placeholder="+7 965 380-81-43">
          <small data-error-for="phone"></small>
        </label>
      </div>

      <label class="field">
        <span>Автомобиль</span>
        <input type="text" name="car" maxlength="80" placeholder="Марка, модель, год — если помните">
        <small data-error-for="car"></small>
      </label>

      <label class="field">
        <span>Что нужно сделать</span>
        <select name="service">
          <option value="">Пока не знаю, нужна консультация</option>
          <option>Диагностика неисправности</option>
          <option>ТО, масло и фильтры</option>
          <option>Ходовая часть</option>
          <option>Тормоза</option>
          <option>Проблема с запуском</option>
          <option>Глушитель / сварочные работы</option>
          <option>Другое</option>
        </select>
      </label>

      <label class="field">
        <span>Опишите проблему *</span>
        <textarea name="message" rows="5" maxlength="1500" required placeholder="Например: стук справа на кочках, машина стала хуже заводиться, нужно заменить масло и фильтры..."></textarea>
        <small data-error-for="message"></small>
      </label>

      <fieldset class="contact-method">
        <legend>Как удобнее ответить</legend>
        <label><input type="radio" name="contact_method" value="call" checked> <span>Звонок</span></label>
        <label><input type="radio" name="contact_method" value="whatsapp"> <span>WhatsApp</span></label>
        <label><input type="radio" name="contact_method" value="telegram"> <span>Telegram</span></label>
      </fieldset>

      <button class="btn btn--primary btn--full" type="submit">
        <span>Отправить описание</span>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
      </button>

      <div class="consents">
        <?= render_consent_checkboxes() ?>
      </div>
      <p class="form-note">Ориентировочную стоимость и ближайшее время обычно уточняют после описания проблемы или осмотра автомобиля.</p>
      <div class="form-status" role="status" aria-live="polite"></div>
    </form>
    <?php
    return (string) ob_get_clean();
}

function render_quick_lead_form(string $id, string $token): string
{
    ob_start();
    ?>
    <form class="lead-form lead-form--compact" id="<?= e($id) ?>" action="/api/lead.php" method="post" data-lead-form novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <input type="hidden" name="page_url" value="">
      <input type="hidden" name="utm" value="">
      <input type="hidden" name="service" value="Быстрая заявка с первого экрана">
      <input type="hidden" name="contact_method" value="call">
      <label class="lead-form__trap" aria-hidden="true">
        Компания
        <input type="text" name="company_site" tabindex="-1" autocomplete="off">
      </label>

      <div class="lead-form__head">
        <p class="section-kicker">Быстрая заявка</p>
        <h2>Оставьте телефон — уточним время</h2>
        <p>Достаточно пары слов о проблеме. Подробности можно обсудить по звонку.</p>
      </div>

      <div class="quick-field-grid">
        <label class="field">
          <span>Имя *</span>
          <input type="text" name="name" autocomplete="name" maxlength="70" required placeholder="Как к вам обращаться">
          <small data-error-for="name"></small>
        </label>

        <label class="field">
          <span>Телефон *</span>
          <input type="tel" name="phone" autocomplete="tel" inputmode="tel" maxlength="40" required placeholder="+7 965 380-81-43">
          <small data-error-for="phone"></small>
        </label>
      </div>

      <label class="field">
        <span>Что случилось *</span>
        <textarea name="message" rows="3" maxlength="700" required placeholder="Например: стук в ходовой, плохо заводится, нужно ТО"></textarea>
        <small data-error-for="message"></small>
      </label>

      <button class="btn btn--primary btn--full" type="submit">
        <span>Жду звонка</span>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
      </button>

      <div class="consents consents--compact">
        <?= render_consent_checkboxes() ?>
      </div>
      <div class="form-status" role="status" aria-live="polite"></div>
    </form>
    <?php
    return (string) ob_get_clean();
}

function render_consent_checkboxes(): string
{
    ob_start();
    ?>
    <label>
      <input type="checkbox" name="privacy_agree" value="1" required>
      <span>Даю <a href="/consent.php" target="_blank" rel="noopener">согласие на обработку персональных данных</a> для обработки моей заявки и обратной связи.</span>
    </label>
    <small data-error-for="privacy_agree"></small>
    <label>
      <input type="checkbox" name="communication_agree" value="1" required>
      <span>Подтверждаю, что ознакомлен(а) с <a href="/privacy.php" target="_blank" rel="noopener">Политикой обработки персональных данных</a>.</span>
    </label>
    <small data-error-for="communication_agree"></small>
    <?php
    return (string) ob_get_clean();
}

$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'AutoRepair',
    'name' => 'Заречье',
    'description' => 'Автосервис в Ногинске: ремонт и обслуживание легковых автомобилей, ТО, ходовая, тормоза, диагностика, помощь с подбором и заказом запчастей.',
    'url' => $siteUrl . '/',
    'telephone' => $phone,
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Индустриальная ул., 26',
        'addressLocality' => 'Ногинск',
        'addressCountry' => 'RU',
    ],
    'openingHoursSpecification' => [[
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        'opens' => '09:00',
        'closes' => '20:00',
    ]],
    'aggregateRating' => [
        '@type' => 'AggregateRating',
        'ratingValue' => '4.9',
        'ratingCount' => '27',
        'reviewCount' => '24',
        'bestRating' => '5',
    ],
    'sameAs' => [$mapUrl],
];
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Автосервис Заречье в Ногинске — ремонт, ТО, ходовая, тормоза</title>
  <meta name="description" content="Автосервис «Заречье» в Ногинске, Индустриальная ул., 26. Ежедневно 09:00–20:00. Опишите проблему с автомобилем — сориентируем по ближайшему времени и возможному ремонту.">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="<?= e($siteUrl . '/') ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="ru_RU">
  <meta property="og:title" content="Автосервис Заречье в Ногинске">
  <meta property="og:description" content="Ремонт и обслуживание легковых автомобилей. По отзывам клиенты отмечают быстрый отклик, человеческое общение и помощь с запчастями.">
  <meta property="og:url" content="<?= e($siteUrl . '/') ?>">
  <meta name="theme-color" content="#0f5c4a">
  <link rel="stylesheet" href="/assets/css/styles.css?v=20260513-5">
  <script type="application/ld+json" nonce="<?= e($nonce) ?>"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}' ?></script>
</head>
<body>
  <a class="skip-link" href="#main">К содержанию</a>

  <header class="site-header" data-header>
    <div class="container site-header__inner">
      <a class="brand" href="/" aria-label="Заречье, главная">
        <span class="brand__mark">З</span>
        <span>
          <strong>Заречье</strong>
          <small>автосервис в Ногинске</small>
        </span>
      </a>

      <button class="nav-toggle" type="button" aria-label="Открыть меню" aria-expanded="false" data-nav-toggle>
        <span></span><span></span><span></span>
      </button>

      <nav class="site-nav" data-nav aria-label="Основная навигация">
        <a href="#services">Услуги</a>
        <a href="#process">Как проходит</a>
        <a href="#reviews">Отзывы</a>
        <a href="#contacts">Контакты</a>
      </nav>

      <a class="header-phone" href="<?= e($phoneHref) ?>">
        <span><?= e($phone) ?></span>
        <small>09:00–20:00 ежедневно</small>
      </a>
    </div>
  </header>

  <main id="main">
    <section class="hero">
      <div class="container hero__grid">
        <div class="hero__content reveal">
          <p class="eyebrow">Ногинск · Индустриальная ул., 26</p>
          <h1>Автосервис «Заречье»: опишите, что случилось с машиной, и получите понятный следующий шаг</h1>
          <p class="hero__lead">Для ТО, ходовой, тормозов, проблем с запуском, глушителем и другими задачами по легковым авто. Без громких обещаний: сначала симптом, осмотр и понятное обсуждение работ.</p>

          <div class="hero__actions">
            <a class="btn btn--primary" href="#hero-lead-form">
              <span>Описать проблему</span>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
            <a class="btn btn--secondary" href="<?= e($phoneHref) ?>">Позвонить</a>
          </div>

          <dl class="proof-strip" aria-label="Ключевые сведения">
            <div><dt>4,9</dt><dd>рейтинг на Яндекс.Картах</dd></div>
            <div><dt>27</dt><dd>оценок</dd></div>
            <div><dt>24</dt><dd>отзыва</dd></div>
          </dl>
        </div>

        <div class="hero__form reveal">
          <?= render_quick_lead_form('hero-lead-form', $token) ?>
        </div>
      </div>
    </section>

    <section class="symptoms section" aria-labelledby="symptoms-title">
      <div class="container symptoms__grid">
        <div class="section__intro reveal">
          <p class="section-kicker">Сначала симптом</p>
          <h2 id="symptoms-title">Не нужно сразу знать точную поломку</h2>
          <p>Вы можете описать звук, поведение машины или ситуацию на дороге. Это быстрее, чем подбирать услугу из технического списка.</p>
        </div>

        <div class="symptom-board reveal" aria-label="Популярные обращения">
          <button type="button" data-symptom="Машина плохо заводится или не запускается.">Плохо заводится</button>
          <button type="button" data-symptom="Появился стук или вибрация в ходовой части.">Стук в ходовой</button>
          <button type="button" data-symptom="Нужно пройти ТО, заменить масло и фильтры.">Нужно ТО</button>
          <button type="button" data-symptom="Нужно проверить тормоза или заменить колодки.">Тормоза / колодки</button>
          <button type="button" data-symptom="Проблема с глушителем, нужны сварочные работы.">Глушитель</button>
          <button type="button" data-symptom="Автомобиль старый, важно понять, возьмутся ли за ремонт.">Старый автомобиль</button>
        </div>
      </div>
    </section>

    <section class="section split" id="lead" aria-labelledby="lead-title">
      <div class="container split__grid split__grid--cta">
        <div class="split__content reveal">
          <p class="section-kicker">Быстрая запись</p>
          <h2 id="lead-title">Можно начать с короткого обращения, а детали описать ниже</h2>
          <p>Если хотите сразу дать больше контекста по автомобилю, используйте нижнюю форму: марка, тема ремонта, удобный способ связи и подробное описание проблемы.</p>

          <div class="trust-list">
            <div>
              <strong>Человеческое объяснение</strong>
              <span>Без лишнего технического давления: сначала понятный разговор о симптомах.</span>
            </div>
            <div>
              <strong>Запчасти без лишних звонков</strong>
              <span>Клиенты отмечают, что детали могут заказать и быстро привезти.</span>
            </div>
            <div>
              <strong>Опыт со старыми авто</strong>
              <span>В отзывах отдельно пишут, что помогают даже с машинами, за которые не каждый берётся.</span>
            </div>
          </div>
        </div>

        <div class="booking-cta reveal">
          <p class="section-kicker">Подробная форма</p>
          <h3>Опишите автомобиль и симптомы — мастеру будет проще сориентировать вас по времени</h3>
          <p>Нижняя форма подходит, если нужно не просто оставить телефон, а заранее объяснить ситуацию: что стучит, когда заводится, какие работы планируете.</p>
          <a class="btn btn--primary" href="#footer-lead-form">
            <span>Перейти к подробной форме</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m-6-6 6 6 6-6"/></svg>
          </a>
        </div>
      </div>
    </section>

    <section class="section services" id="services" aria-labelledby="services-title">
      <div class="container">
        <div class="section__intro section__intro--wide reveal">
          <p class="section-kicker">Услуги</p>
          <h2 id="services-title">Ремонт и обслуживание легковых автомобилей</h2>
          <p>Ниже — направления, которые прямо встречаются в отзывах и типовых обращениях. Если вашей проблемы нет в списке, лучше описать симптом в форме.</p>
        </div>

        <div class="service-grid">
          <article class="service-card reveal">
            <span class="service-card__index">01</span>
            <h3>ТО, масло и фильтры</h3>
            <p>Плановое обслуживание, замена масла, фильтров и сопутствующий осмотр автомобиля.</p>
            <button type="button" data-service="ТО, масло и фильтры">Выбрать</button>
          </article>
          <article class="service-card reveal">
            <span class="service-card__index">02</span>
            <h3>Ходовая часть</h3>
            <p>По отзывам клиенты обращаются с ремонтом ходовой, стуками, вибрациями и износом деталей.</p>
            <button type="button" data-service="Ходовая часть">Выбрать</button>
          </article>
          <article class="service-card reveal">
            <span class="service-card__index">03</span>
            <h3>Тормоза</h3>
            <p>Проверка тормозной системы, замена колодок и обсуждение дальнейших работ после осмотра.</p>
            <button type="button" data-service="Тормоза">Выбрать</button>
          </article>
          <article class="service-card reveal">
            <span class="service-card__index">04</span>
            <h3>Запуск двигателя</h3>
            <p>Помощь, когда автомобиль плохо заводится: от клеммы АКБ до поиска причины неисправности.</p>
            <button type="button" data-service="Проблема с запуском">Выбрать</button>
          </article>
          <article class="service-card reveal">
            <span class="service-card__index">05</span>
            <h3>Глушитель и сварочные работы</h3>
            <p>В отзывах упоминают сварочные работы по глушителю и быстрый подход к таким задачам.</p>
            <button type="button" data-service="Глушитель / сварочные работы">Выбрать</button>
          </article>
          <article class="service-card reveal">
            <span class="service-card__index">06</span>
            <h3>Диагностика и подсказки</h3>
            <p>Клиенты отмечают, что мастера дополнительно смотрят автомобиль и предупреждают о будущих проблемах.</p>
            <button type="button" data-service="Диагностика неисправности">Выбрать</button>
          </article>
        </div>
      </div>
    </section>

    <section class="section process" id="process" aria-labelledby="process-title">
      <div class="container process__grid">
        <div class="section__intro reveal">
          <p class="section-kicker">Процесс</p>
          <h2 id="process-title">Что происходит после обращения</h2>
          <p>Простая схема помогает заранее понять, где появится оценка работ и когда обсуждаются запчасти.</p>
        </div>

        <ol class="timeline">
          <li class="reveal">
            <span>1</span>
            <div>
              <h3>Вы описываете проблему</h3>
              <p>Звонком или через форму: симптомы, автомобиль, срочность, удобный способ связи.</p>
            </div>
          </li>
          <li class="reveal">
            <span>2</span>
            <div>
              <h3>Мастер уточняет детали</h3>
              <p>По отзывам Владимир быстро разбирается в проблеме и помогает понять, что проверять сначала.</p>
            </div>
          </li>
          <li class="reveal">
            <span>3</span>
            <div>
              <h3>Осмотр и ориентир по работам</h3>
              <p>Стоимость и состав работ корректно обсуждать после осмотра, чтобы не обещать лишнего заранее.</p>
            </div>
          </li>
          <li class="reveal">
            <span>4</span>
            <div>
              <h3>Ремонт и рекомендации</h3>
              <p>Если видно будущие проблемы, об этом говорят отдельно, чтобы вы могли планировать ремонт спокойно.</p>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <section class="section evidence" id="reviews" aria-labelledby="reviews-title">
      <div class="container">
        <div class="section__intro section__intro--wide reveal">
          <p class="section-kicker">Доверие</p>
          <h2 id="reviews-title">Что клиенты отмечают в отзывах</h2>
          <p>Используем только аккуратные смыслы из отзывов: без длинного копирования и без обещаний, которых нет в исходных данных.</p>
        </div>

        <div class="review-grid">
          <article class="review-card reveal">
            <h3>Быстро реагируют</h3>
            <p>Люди пишут, что на обращение отвечают оперативно, а часть работ получается сделать в день обращения или на следующий день.</p>
          </article>
          <article class="review-card reveal">
            <h3>Помогают с запчастями</h3>
            <p>В отзывах повторяется удобный момент: запчасти можно заказать на месте, и нужные детали быстро привозят.</p>
          </article>
          <article class="review-card reveal">
            <h3>Без лишней холодности</h3>
            <p>Клиенты отмечают вежливое, человеческое общение и понятные объяснения по будущим проблемам автомобиля.</p>
          </article>
          <article class="review-card reveal">
            <h3>Берутся за непростые случаи</h3>
            <p>Отдельно упоминают помощь со старыми автомобилями, за которые не каждый сервис готов взяться.</p>
          </article>
        </div>

        <div class="yandex-line reveal">
          <div>
            <strong>4,9 на Яндекс.Картах</strong>
            <span>27 оценок и 24 отзыва по предоставленным данным</span>
          </div>
          <a class="btn btn--secondary" href="<?= e($mapUrl) ?>" target="_blank" rel="noopener">Открыть Яндекс.Карты</a>
        </div>
      </div>
    </section>

    <section class="section faq" aria-labelledby="faq-title">
      <div class="container faq__grid">
        <div class="section__intro reveal">
          <p class="section-kicker">Вопросы</p>
          <h2 id="faq-title">Коротко о частых сомнениях</h2>
        </div>

        <div class="accordion" data-accordion>
          <details class="reveal">
            <summary>Можно заранее узнать точную цену?</summary>
            <p>Ориентир можно обсудить по описанию, но корректная стоимость зависит от осмотра автомобиля, состояния деталей и нужных запчастей.</p>
          </details>
          <details class="reveal">
            <summary>Если я не знаю, что именно сломалось?</summary>
            <p>Так и напишите: звук, запах, когда проявляется проблема, что менялось недавно. Сервису этого достаточно, чтобы начать разговор.</p>
          </details>
          <details class="reveal">
            <summary>Берутся ли за старые автомобили?</summary>
            <p>В отзывах клиенты отмечают, что в «Заречье» помогали со старыми машинами. Лучше описать модель и проблему заранее.</p>
          </details>
          <details class="reveal">
            <summary>Можно ли решить вопрос с запчастями?</summary>
            <p>По отзывам клиентам помогают с подбором и заказом запчастей, а детали часто быстро привозят.</p>
          </details>
        </div>
      </div>
    </section>

    <section class="section final-cta" id="contacts" aria-labelledby="contacts-title">
      <div class="container final-cta__grid">
        <div class="contact-panel reveal">
          <p class="section-kicker">Контакты</p>
          <h2 id="contacts-title">Автосервис «Заречье» в Ногинске</h2>
          <dl>
            <div>
              <dt>Адрес</dt>
              <dd>Индустриальная ул., 26, Ногинск</dd>
            </div>
            <div>
              <dt>Телефон</dt>
              <dd><a href="<?= e($phoneHref) ?>"><?= e($phone) ?></a></dd>
            </div>
            <div>
              <dt>График</dt>
              <dd>Ежедневно 09:00–20:00</dd>
            </div>
          </dl>
          <div class="contact-panel__actions">
            <a class="btn btn--primary" href="<?= e($phoneHref) ?>">Позвонить</a>
            <a class="btn btn--secondary" href="<?= e($mapUrl) ?>" target="_blank" rel="noopener">Построить маршрут</a>
          </div>
        </div>

        <div class="reveal" id="final-form">
          <?= render_lead_form('footer-lead-form', 'Опишите проблему заранее', 'Так мастеру будет проще сориентировать вас по времени и возможному ремонту.', $token) ?>
        </div>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container site-footer__inner">
      <p>© <?= date('Y') ?> Заречье, автосервис в Ногинске</p>
      <nav aria-label="Юридическая информация">
        <a href="/privacy.php">Политика обработки персональных данных</a>
        <a href="/consent.php">Согласие на обработку персональных данных</a>
      </nav>
    </div>
  </footer>

  <div class="mobile-cta" aria-label="Быстрые действия">
    <a href="<?= e($phoneHref) ?>">Позвонить</a>
    <a href="#footer-lead-form">Описать проблему</a>
  </div>

  <script src="/assets/js/app.js" defer></script>
</body>
</html>
