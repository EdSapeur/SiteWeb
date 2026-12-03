<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MediaItem extends Model
{
    protected $fillable = ['media_folder_id', 'path', 'original_filename'];

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'media_folder_id');
    }

    public function url(): string
    {
        return Storage::url($this->path);
    }

    /**
     * Whether a book or blog post currently points to this image — used
     * to block deletion from the library while it's in use.
     */
    public function isInUse(): bool
    {
        return Book::where('cover_media_id', $this->id)->orWhere('back_cover_media_id', $this->id)->exists()
            || BlogPost::where('image_media_id', $this->id)->exists();
    }
}
