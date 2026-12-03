<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Introduces the media library: folders ("media_folders") containing
 * images ("media_items", disk-relative paths on the "public" disk — the
 * same disk book covers and blog images already used). Books and blog
 * posts now reference a media item instead of uploading their own file
 * directly.
 *
 * The "cover_path"/"back_cover_path"/"image_path" string columns are kept
 * as-is (every existing view already renders them via Storage::url()) —
 * they're kept in sync from the linked media item on save, so nothing
 * elsewhere needs to change. The backfill below creates one media item
 * per distinct existing path (so two books sharing a path share the
 * library entry) and links it back, with covers/back-covers filed under
 * "Roman" and blog images under "Général", exactly matching what's
 * already on disk today.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('media_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_folder_id')->constrained()->restrictOnDelete();
            $table->string('path');
            $table->string('original_filename');
            $table->timestamps();
        });

        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('cover_media_id')->nullable()->after('cover_path')->constrained('media_items')->nullOnDelete();
            $table->foreignId('back_cover_media_id')->nullable()->after('back_cover_path')->constrained('media_items')->nullOnDelete();
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->foreignId('image_media_id')->nullable()->after('image_path')->constrained('media_items')->nullOnDelete();
        });

        $romanId = DB::table('media_folders')->insertGetId(['name' => 'Roman', 'created_at' => now(), 'updated_at' => now()]);
        $generalId = DB::table('media_folders')->insertGetId(['name' => 'Général', 'created_at' => now(), 'updated_at' => now()]);

        $this->backfill('books', 'cover_path', 'cover_media_id', $romanId);
        $this->backfill('books', 'back_cover_path', 'back_cover_media_id', $romanId);
        $this->backfill('blog_posts', 'image_path', 'image_media_id', $generalId);
    }

    /**
     * One media item per distinct existing path in $pathColumn, filed
     * under $folderId, then every row sharing that path gets $fkColumn
     * pointed at it.
     */
    protected function backfill(string $table, string $pathColumn, string $fkColumn, int $folderId): void
    {
        $paths = DB::table($table)->whereNotNull($pathColumn)->distinct()->pluck($pathColumn);

        foreach ($paths as $path) {
            $mediaId = DB::table('media_items')->insertGetId([
                'media_folder_id' => $folderId,
                'path' => $path,
                'original_filename' => basename($path),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table($table)->where($pathColumn, $path)->update([$fkColumn => $mediaId]);
        }
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('image_media_id');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('back_cover_media_id');
            $table->dropConstrainedForeignId('cover_media_id');
        });

        Schema::dropIfExists('media_items');
        Schema::dropIfExists('media_folders');
    }
};
