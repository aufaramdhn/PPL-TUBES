# Artefak Perancangan (`artifacts/perancangan/`)

Folder ini berisi artefak desain sistem sebelum (*Before*) dan sesudah (*After*) pemeliharaan kategori **Perfective** pada FocusToday (`PPL-TUBES`).

## Daftar Berkas

| Berkas | Status | Keterangan |
| :--- | :--- | :--- |
| `ERD_BEFORE.png` & `ERD_BEFORE.puml` | **Selesai** | Entity Relationship Diagram baseline (**8 tabel**: `users`, `categories`, `articles`, `article_blocks`, `comments`, `tags`, `article_tag`, `sessions`). |
| `ERD_AFTER.png` & `ERD_AFTER.puml` | **Selesai** | Entity Relationship Diagram sesudah `MR-PRF-03` (**9 tabel**, dengan tambahan tabel `bookmarks` berelasi `user_id` & `article_id` plus unique constraint). |
| `UML_BEFORE.png` & `UML_BEFORE.puml` | **Selesai** | UML Class Diagram baseline (memperlihatkan *fat controller*, duplikasi CRUD artikel/komentar, dan duplikasi `scopeFilter()` di 4 model). |
| `UML_SEQUENCE_BEFORE.png` | **Selesai** | Sequence Diagram akses kategori sebelum implementasi paginasi (`DetailKategoriController`). |
| `UML_AFTER.puml` | **Selesai** | Class diagram aktual sesudah integrasi `MR-COR-01..03`, `MR-PRF-01`, `MR-PRF-02`, dan `MR-PRF-03` (`ArticleFormRequest`, `ArticleService`, `CommentService`, `Filterable`, `Bookmark`, `ArticleContentSanitizer`, `IsEditor`). |
| `UML_AFTER.png` | **Selesai** | Hasil render `UML_AFTER.puml` (102 KB PNG) yang mencerminkan arsitektur *thin controllers* dan *service layer* aktual. |
