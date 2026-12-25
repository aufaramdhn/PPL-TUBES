# Artefak Perancangan (`artifacts/perancangan/`)

Folder ini berisi artefak desain sistem sebelum (*Before*) dan sesudah (*After*) pemeliharaan kategori **Perfective** pada FocusToday (`PPL-TUBES`).

## Daftar Berkas

| Berkas | Status | Keterangan |
| :--- | :--- | :--- |
| `ERD_BEFORE.png` & `ERD_BEFORE.puml` | **Selesai** | Entity Relationship Diagram baseline (**8 tabel**: `users`, `categories`, `articles`, `article_blocks`, `comments`, `tags`, `article_tag`, `sessions`). |
| `ERD_AFTER.png` & `ERD_AFTER.puml` | **Selesai** | Entity Relationship Diagram sesudah `MR-PRF-03` (**9 tabel**, dengan tambahan tabel `bookmarks` berelasi `user_id` & `article_id` plus unique constraint). |
| `UML_BEFORE.png` & `UML_BEFORE.puml` | **Selesai** | UML Class Diagram baseline (memperlihatkan *fat controller*, duplikasi CRUD artikel/komentar, dan duplikasi `scopeFilter()` di 4 model). |
| `UML_SEQUENCE_BEFORE.png` | **Selesai** | Sequence Diagram akses kategori sebelum implementasi paginasi (`DetailKategoriController`). |
| `UML_AFTER.puml` | **Selesai** | Class diagram final `v2.0-maintained` sesudah integrasi seluruh 10 MR (`MR-COR-01..04`, `MR-ADP-01..03`, `MR-PRF-01..03`: `ArticleFormRequest`, `ArticleService`, `CommentService`, `YoutubeService`, `Filterable`, `Bookmark`, `ArticleContentSanitizer`, `IsEditor`). |
| `UML_AFTER.png` | **Selesai** | Hasil render `UML_AFTER.puml` (114 KB PNG) yang mencerminkan arsitektur final *thin controllers* dan *service layer* seluruh 10 MR. |
