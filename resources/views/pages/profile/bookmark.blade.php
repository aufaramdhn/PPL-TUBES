<x-sidebar-profile>
    <x-slot:title>
        Bookmark Saya - FocusToday
    </x-slot:title>
    <x-slot:headerProfile>
        Artikel Tersimpan (Bookmark)
    </x-slot:headerProfile>

    <div class="bg-white rounded-lg border border-gray-200 p-6">
        @if ($bookmarks->isEmpty())
            <div class="text-center py-12 text-gray-500">
                <x-ri-bookmark-line class="w-12 h-12 mx-auto mb-3 text-gray-300" />
                <p class="font-medium text-gray-700 mb-1">Belum ada artikel yang disimpan</p>
                <p class="text-sm text-gray-500 mb-4">Klik tombol "Simpan Artikel" di halaman berita untuk membacanya lagi nanti.</p>
                <a href="{{ route('home') }}"
                    class="inline-block px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                    Jelajahi Berita
                </a>
            </div>
        @else
            <div class="grid md:grid-cols-2 gap-5">
                @foreach ($bookmarks as $article)
                    <div class="rounded-lg border border-gray-200 overflow-hidden flex flex-col justify-between hover:shadow-md transition">
                        <div>
                            <a href="{{ route('articles.show', $article->slug) }}" class="block overflow-hidden h-44 bg-gray-100">
                                <img src="{{ $article->thumbnail_url }}" alt="{{ $article->title }}"
                                    class="w-full h-full object-cover hover:scale-105 transition-transform duration-300" />
                            </a>
                            <div class="p-4">
                                <span class="inline-block px-2.5 py-0.5 bg-blue-100 text-blue-700 text-xs font-medium rounded-full mb-2">
                                    {{ $article->category->name ?? 'Umum' }}
                                </span>
                                <a href="{{ route('articles.show', $article->slug) }}"
                                    class="block font-bold text-gray-900 hover:text-blue-600 transition line-clamp-2 mb-2">
                                    {{ $article->title }}
                                </a>
                                @php
                                    $firstTextBlock = $article->blocks->firstWhere('type', 'text');
                                @endphp
                                <p class="text-sm text-gray-600 line-clamp-2">
                                    {{ $firstTextBlock ? Str::limit(strip_tags($firstTextBlock->content), 110, '...') : 'Tidak ada ringkasan.' }}
                                </p>
                            </div>
                        </div>

                        <div class="px-4 pb-4 pt-2 border-t border-gray-100 flex items-center justify-between gap-2">
                            <a href="{{ route('articles.show', $article->slug) }}"
                                class="text-sm font-medium text-blue-600 hover:text-blue-800 transition">
                                Baca Artikel →
                            </a>
                            <form action="{{ route('profile.bookmark.destroy', $article) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-md transition cursor-pointer">
                                    <x-ri-delete-bin-line class="w-3.5 h-3.5" />
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($bookmarks->hasPages())
                <div class="mt-6 border-t border-gray-100 pt-2">
                    <x-pagination :paginator="$bookmarks" />
                </div>
            @endif
        @endif
    </div>
</x-sidebar-profile>
