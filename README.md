# Section Kit

Рушій секцій сторінок для WordPress-тем на Secure Custom Fields (або ACF PRO). Один плагін для всіх проєктів: виправлення робляться тут і доходять до сайтів новим релізом, а не копіюванням коду між темами.

## Що робить

- **Секції замість редактора блоків.** Типи записів із правил розташування групи полів теми (`post_type ==`) редагуються одним полем Flexible Content `sections`. Редактор блоків для них вимкнено, Site Editor лишається.
- **Розмітка — у темі.** Макет `<name>` рендерить `sections/<name з - замість _>/view.php` активної теми (дочірньої — першою). У view доступні `$section` (значення рядка) і `$index` (позиція, з 0).
- **Хелпери екранування** для view: `seckit_field_text()`, `_lines()`, `_rich()` (лише структура: p, h2–h4, списки, цитата, посилання, зображення), `_rows()`, `_link()`, `_image()`, `seckit_section_heading_tag( $index )` — h1 для першої секції, h2 для решти.
- **Копія секцій у `post_content`** для пошуку, уривків, RSS і SEO-плагінів (`acf/save_post`). Після деплою зі зміненим `view.php`: `wp eval 'print_r( seckit_rebuild_sections_content() );'`.
- **Local JSON групи полів теми** (`acf-json/` теми): `wp eval 'seckit_sync_field_groups();'` імпортує нові й новіші в базу.
- **Групи полів лише для читання** поза середовищами `local` / `development` (`wp_get_environment_type()`); WP-CLI не обмежений.
- **Контакти сайту** — сторінка налаштувань (телефони, email, адреса, графік, карта, соцмережі), дані — `seckit_site_contacts()`. Розмітку робить тема. Якщо макет проєкту потребує інших полів (кілька філій тощо), сторінку вимикають — `add_filter( 'seckit_site_contacts_enabled', '__return_false' );` — і роблять свою в темі; `seckit_site_contacts()` тоді повертає порожній набір, збережені значення лишаються в базі.
- **Латинські slug-и й назви файлів** за офіційною українською транслітерацією (КМУ № 55, 2010).
- Панель текстового редактора `Text` і вставка без форматування.

## Підключення в темі

```php
// Ключ групи полів «Секції сторінок» теми (типово group_seckit_sections).
add_filter( 'seckit_sections_group', fn() => 'group_<префікс>_sections' );

// Записи, що лишаються з редактором блоків (кошик, оформлення, кабінет WooCommerce).
add_filter( 'seckit_sections_excluded_post_ids', fn( $ids ) => array_merge( $ids, array( wc_get_page_id( 'cart' ) ) ) );
```

Шаблон теми рендерить секції через `seckit_render_sections( $post_id, $template_has_title )`.

Фільтри: `seckit_sections_group`, `seckit_site_contacts_enabled`, `seckit_sections_excluded_post_types`, `seckit_sections_excluded_post_ids`, `seckit_section_view_path`, `seckit_link_title_groups`, `seckit_social_networks`.

**Не міняти після запуску сайту:** ключі полів і назви макетів (на них посилаються збережені дані), назви полів контактів `seckit_*`, meta-ключ `_seckit_sections_content`.

## Встановлення

`setup.sh` проєкту:

```sh
wp plugin install https://github.com/stanislawusenko/section-kit/releases/download/v0.1.2/section-kit.zip --activate
```

Потрібні PHP 8.3+, WordPress 6.5+, Secure Custom Fields або ACF PRO. Без поля плагіна сайт працює: секції не рендеряться, повертається редактор блоків, в адмінці — попередження.

## Реліз

1. Підняти версію в `section-kit.php` (заголовок і `SECKIT_VERSION`).
2. `git tag v0.1.1 && git push --tags` — GitHub Actions збирає `section-kit.zip` і додає до релізу.
3. У проєктах поміняти версію в URL у `scripts/wp-init.sh`, на сервері — `wp plugin install <url> --force`.

## Переклад

Рядки — англійською, переклад — `languages/section-kit-uk.po`. Після зміни рядків:

```sh
wp i18n make-pot . languages/section-kit.pot
msgmerge --no-fuzzy-matching -U languages/section-kit-uk.po languages/section-kit.pot
wp i18n make-mo languages/section-kit-uk.po && wp i18n make-php languages/section-kit-uk.po
```
