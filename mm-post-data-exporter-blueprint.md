# Blueprint: MM Post Data Exporter

**Plugin Slug:** `mm-post-data-exporter`
**Text Domain:** `mm-post-data-exporter`
**Tujuan:** Membantu admin/SEO practitioner mengekspor Title + Permalink (dan metadata lain) dari post list (`edit.php`) langsung ke clipboard, untuk mempercepat proses internal link building.

---

## 1. Ringkasan Fungsional

| Aspek | Detail |
|---|---|
| Target screen | `edit.php` (post list), mendukung semua filter bawaan: `tag`, `category_name`, `author`, `post_type`, `s` (search), `post_status` |
| Trigger | Tombol di atas/bawah tabel post list |
| Mode | **Export All** (ikut filter aktif di URL) dan **Export Selected** (checkbox tercentang) |
| Output | Teks terformat, langsung disalin ke clipboard (tanpa reload halaman) |
| Kolom data | Configurable lewat Settings page: Title, Permalink, Category, Tag, Author, Date, Status, Post ID, Excerpt |
| Delimiter | Configurable: `|` (default), `,`, `;`, Tab, atau custom |

---

## 2. Struktur File Plugin

```
mm-post-data-exporter/
├── mm-post-data-exporter.php        # Main plugin file (bootstrap, header)
├── uninstall.php                    # Cleanup options saat uninstall
├── readme.txt                       # WP.org readme (standar format)
├── includes/
│   ├── class-mm-pde-loader.php      # Register hooks (actions/filters)
│   ├── class-mm-pde-admin.php       # Render tombol di edit.php, enqueue assets
│   ├── class-mm-pde-settings.php    # Settings page (Settings API)
│   ├── class-mm-pde-ajax.php        # Handler AJAX export all & selected
│   ├── class-mm-pde-formatter.php   # Susun data → string sesuai delimiter/kolom
│   └── class-mm-pde-data.php        # Query WP_Query berdasar filter GET params
├── assets/
│   ├── js/
│   │   └── admin-export.js          # Tombol click handler, clipboard API
│   └── css/
│       └── admin-export.css         # Styling tombol & notice
└── languages/
    └── mm-post-data-exporter.pot
```

Class prefix: `MM_PDE_` (hindari collision, wajib untuk WP.org).

---

## 3. Penempatan UI (Tombol Export)

Gunakan hook `manage_posts_extra_tablenav` (muncul di atas & bawah tabel list, tanpa mengganggu bulk actions bawaan):

```php
add_action( 'manage_posts_extra_tablenav', array( $this, 'render_export_buttons' ) );

public function render_export_buttons( $which ) {
    if ( $which !== 'top' ) {
        return; // cukup render sekali di atas
    }
    $screen = get_current_screen();
    if ( ! $screen || 'edit' !== $screen->base ) {
        return;
    }
    ?>
    <div class="mm-pde-toolbar alignleft actions">
        <button type="button" class="button" id="mm-pde-export-all">
            <?php esc_html_e( 'Copy All to Clipboard', 'mm-post-data-exporter' ); ?>
        </button>
        <button type="button" class="button" id="mm-pde-export-selected">
            <?php esc_html_e( 'Copy Selected to Clipboard', 'mm-post-data-exporter' ); ?>
        </button>
        <span class="mm-pde-status" aria-live="polite"></span>
    </div>
    <?php
}
```

Enqueue script/style **hanya** di `edit.php`:

```php
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( 'edit.php' !== $hook ) {
        return;
    }
    wp_enqueue_script( 'mm-pde-admin', MM_PDE_URL . 'assets/js/admin-export.js', array( 'jquery' ), MM_PDE_VERSION, true );
    wp_localize_script( 'mm-pde-admin', 'mmPdeData', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'mm_pde_export_nonce' ),
        'strings' => array(
            'copied'  => __( 'Copied to clipboard!', 'mm-post-data-exporter' ),
            'empty'   => __( 'No posts selected.', 'mm-post-data-exporter' ),
            'error'   => __( 'Export failed. Please try again.', 'mm-post-data-exporter' ),
        ),
    ) );
} );
```

---

## 4. Alur Kerja

### A. Export All (ikut filter aktif)
1. JS baca `window.location.search` (berisi `tag=ai`, `category_name=...`, `author=...`, dst).
2. Kirim query string tersebut via AJAX (`action=mm_pde_export_all`).
3. Server: parse parameter → build `WP_Query` args (mapping sama seperti yang WP pakai untuk render list), set `posts_per_page => -1` supaya **semua** hasil terambil (bukan cuma halaman saat ini).
4. Loop hasil query → `class-mm-pde-formatter.php` susun teks sesuai kolom & delimiter tersimpan di Settings.
5. Return teks via `wp_send_json_success( array( 'text' => $formatted ) )`.
6. JS terima response → `navigator.clipboard.writeText(text)` → tampilkan notice sukses.

### B. Export Selected
1. JS scan `input[name="post[]"]:checked` di DOM (checkbox bawaan WP list table) → kumpulkan array post ID.
2. Jika kosong → tampilkan pesan `strings.empty`, hentikan (tanpa AJAX call).
3. Kirim array ID via AJAX (`action=mm_pde_export_selected`).
4. Server: `sanitize` tiap ID (`array_map('absint', ...)`), verifikasi `current_user_can('edit_post', $id)` per post, ambil data via `get_post()` + taxonomy functions.
5. Format & return sama seperti alur A.

### Skeleton AJAX Handler

```php
add_action( 'wp_ajax_mm_pde_export_all', array( $this, 'handle_export_all' ) );
add_action( 'wp_ajax_mm_pde_export_selected', array( $this, 'handle_export_selected' ) );

public function handle_export_all() {
    check_ajax_referer( 'mm_pde_export_nonce', 'nonce' );

    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'mm-post-data-exporter' ) ), 403 );
    }

    $query_args = MM_PDE_Data::build_query_args_from_request( $_POST ); // sanitasi di dalam
    $query      = new WP_Query( $query_args );

    $rows = array();
    foreach ( $query->posts as $post ) {
        $rows[] = MM_PDE_Data::get_row_data( $post );
    }

    $text = MM_PDE_Formatter::format_rows( $rows );
    wp_send_json_success( array( 'text' => $text, 'count' => count( $rows ) ) );
}
```

**Catatan sanitasi filter GET:** whitelist parameter yang diterima (`tag`, `category_name`, `author`, `post_type`, `s`, `post_status`, `m`), semua lewat `sanitize_text_field()` / `absint()` sebelum dipakai di `WP_Query`. Jangan pernah pass `$_GET`/`$_POST` mentah ke `WP_Query`.

---

## 5. Format Output Default

Sesuai kolom bawaan post list, delimiter default `|`:

```
Judul Post Pertama | https://hardawebpro.com/judul-post-pertama/ | Kecerdasan Buatan | ai, seo | Budi Haryono
Judul Post Kedua | https://hardawebpro.com/judul-post-kedua/ | Marketing | ai | Budi Haryono
```

Header row (opsional, toggle di Settings):
```
Title | Permalink | Category | Tags | Author
```

- Multiple tags/categories digabung dengan koma di dalam selnya sendiri (tidak pakai delimiter utama, supaya kolom tidak rancu saat di-paste ke Excel/Sheets).
- Baris baru (`\n`) memisahkan tiap post.

---

## 6. Settings Page

Lokasi: **Settings → Post Data Exporter** (`add_options_page`, capability `manage_options`).

| Field | Tipe | Opsi | Default |
|---|---|---|---|
| Columns to export | Checkbox group | Title, Permalink, Post ID, Category, Tags, Author, Date, Status, Excerpt, Post Type | Title, Permalink, Category, Tags, Author |
| Delimiter | Radio + custom text input | Pipe `\|`, Comma `,`, Semicolon `;`, Tab, Custom | Pipe `\|` |
| Include header row | Checkbox | Yes/No | No |
| Multi-value separator (tag/category) | Text input | default `,` | `,` |

Simpan sebagai **satu option array**: `mm_pde_settings` (best practice WP.org — hindari banyak row `wp_options`).

```php
register_setting( 'mm_pde_settings_group', 'mm_pde_settings', array( $this, 'sanitize_settings' ) );

public function sanitize_settings( $input ) {
    $output = array();
    $allowed_columns = array( 'title', 'permalink', 'post_id', 'category', 'tags', 'author', 'date', 'status', 'excerpt', 'post_type' );
    $output['columns']   = array_values( array_intersect( (array) ( $input['columns'] ?? array() ), $allowed_columns ) );
    $output['delimiter'] = $input['delimiter'] === 'custom'
        ? sanitize_text_field( $input['custom_delimiter'] ?? '|' )
        : sanitize_text_field( $input['delimiter'] ?? '|' );
    $output['include_header'] = ! empty( $input['include_header'] );
    $output['multi_separator'] = sanitize_text_field( $input['multi_separator'] ?? ',' );
    return $output;
}
```

---

## 7. Keamanan (Wajib untuk WP.org Review)

- [ ] Nonce di setiap AJAX call (`check_ajax_referer`).
- [ ] Capability check: `edit_posts` untuk export, `manage_options` untuk settings; untuk **Export Selected** cek juga `current_user_can( 'edit_post', $id )` per post ID (mencegah user tanpa akses mengekstrak post orang lain/private post).
- [ ] Sanitasi semua input (`sanitize_text_field`, `absint`, `array_map`).
- [ ] Escaping semua output HTML di admin (`esc_html`, `esc_attr`, `esc_url`) — teks yang dikirim ke clipboard **tidak** di-`esc_html` (karena bukan HTML), tapi tetap lolos `wp_strip_all_tags()` + `html_entity_decode()` supaya nama kategori/tag tidak muncul sebagai entity (`&amp;` dsb).
- [ ] Tidak ada direct file access: `if ( ! defined( 'ABSPATH' ) ) exit;` di setiap file PHP.
- [ ] `uninstall.php` menghapus option `mm_pde_settings`.
- [ ] Tidak ada external HTTP request/tracking (menghindari flag privacy saat review WP.org).

---

## 8. Internasionalisasi (i18n)

- Text domain **harus sama persis** dengan slug: `mm-post-data-exporter`.
- Semua string user-facing dibungkus `__()` / `esc_html__()` / `esc_attr__()`.
- `Domain Path: /languages` di header plugin.
- Generate `.pot` file pakai WP-CLI: `wp i18n make-pot . languages/mm-post-data-exporter.pot`.

---

## 9. Plugin Header (Main File)

```php
<?php
/**
 * Plugin Name:       MM Post Data Exporter
 * Plugin URI:        https://hardawebpro.com/plugins/mm-post-data-exporter
 * Description:       Export post title, permalink, and metadata directly to clipboard for faster internal link building.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            HardaWebPro
 * Author URI:        https://hardawebpro.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mm-post-data-exporter
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
```

---

## 10. readme.txt (Checklist Wajib untuk Submission)

- [ ] `Stable tag` sesuai versi rilis (bukan `trunk`).
- [ ] `Tested up to` diisi versi WP terbaru saat submit.
- [ ] Short description ≤ 150 karakter.
- [ ] Section: Description, Installation, FAQ, Screenshots, Changelog.
- [ ] Maks 5 tags relevan, misal: `export`, `internal linking`, `seo`, `clipboard`, `admin`.
- [ ] Cek ketersediaan slug `mm-post-data-exporter` di WP.org sebelum submit (hindari konflik nama).

---

## 11. Testing Checklist

- [ ] Test dengan filter `?tag=`, `?category_name=`, `?author=`, `?s=`, kombinasi filter sekaligus.
- [ ] Test post type lain (jika CPT publik ditambahkan ke scope — lihat Roadmap).
- [ ] Test dengan 0 hasil (filter tidak match apapun) → notice "no posts found".
- [ ] Test Export Selected tanpa centang apapun → notice "No posts selected", tanpa AJAX call terkirim.
- [ ] Test dengan private/draft post — pastikan capability check bekerja untuk user non-admin (misal role Author hanya bisa export post miliknya sendiri).
- [ ] Test clipboard di browser yang tidak support `navigator.clipboard` (fallback: `document.execCommand('copy')` via hidden textarea, atau tampilkan textarea manual untuk copy-paste manual).
- [ ] Test delimiter custom (misal titik koma, tab) ter-paste dengan benar di Excel/Google Sheets.

---

## 12. Roadmap (Opsional, Pasca v1.0)

| Versi | Fitur |
|---|---|
| v1.0 | Core: Export All/Selected, Settings kolom & delimiter |
| v1.1 | Dukungan Custom Post Type (bukan hanya `post`) |
| v1.2 | Export ke file (CSV/TXT) sebagai alternatif clipboard |
| v1.3 | Preview modal sebelum copy (lihat data sebelum disalin) |
| v1.4 | Bulk action alternatif: tambahkan opsi "Copy to Clipboard" langsung di dropdown Bulk Actions (selain tombol dedicated) |

---

## Ringkasan Keputusan Desain

1. **Hook tombol:** `manage_posts_extra_tablenav` — aman, tidak bentrok dengan bulk actions bawaan.
2. **Export All** selalu ambil ulang data via `WP_Query` server-side (bukan scraping DOM), supaya akurat termasuk post di halaman lain (pagination).
3. **Export Selected** baca checkbox langsung dari DOM lewat JS, tanpa perlu submit form.
4. **Clipboard API** (`navigator.clipboard.writeText`) sebagai primary method, dengan fallback `execCommand` untuk browser lama.
5. Semua opsi kolom & delimiter disimpan dalam **satu option** (`mm_pde_settings`) sesuai best practice WP.org.
