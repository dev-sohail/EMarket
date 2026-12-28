<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Makes every banner placement capable of rendering the same media contract:
 * a single image, a carousel of images, a standalone video, or a video/image
 * used as the slide background. The legacy `image`, `images` and `media_id`
 * columns stay in place so existing banners keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            foreach ([
                'media_type' => ['string', 20, 'image'],
                'background_type' => ['string', 20, 'none'],
                'layout' => ['string', 20, 'split'],
            ] as $column => $definition) {
                if (! Schema::hasColumn('banners', $column)) {
                    $table->string($column, $definition[1])->default($definition[2])->after('image');
                }
            }

            foreach (['video_path', 'poster_path', 'mobile_image', 'background_image', 'background_video'] as $column) {
                if (! Schema::hasColumn('banners', $column)) {
                    $table->string($column, 255)->nullable()->after('image');
                }
            }

            if (! Schema::hasColumn('banners', 'overlay_opacity')) {
                $table->unsignedTinyInteger('overlay_opacity')->default(35)->after('color');
            }

            foreach (['autoplay', 'muted', 'loop'] as $column) {
                if (! Schema::hasColumn('banners', $column)) {
                    $table->boolean($column)->default(true)->after('timedelay');
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            foreach ([
                'media_type', 'background_type', 'layout', 'video_path', 'poster_path',
                'mobile_image', 'background_image', 'background_video', 'overlay_opacity',
                'autoplay', 'muted', 'loop',
            ] as $column) {
                if (Schema::hasColumn('banners', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
