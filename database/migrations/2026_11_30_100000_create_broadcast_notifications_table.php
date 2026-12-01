<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broadcast_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 30)->default('marketing'); // marketing (needs marketing consent) | announcement
            $table->string('title');
            $table->text('body');
            $table->string('image')->nullable();              // <folder>/<file> on the public disk
            $table->string('action', 50)->nullable();         // screen the app should open
            $table->string('url', 500)->nullable();           // optional external link
            $table->string('audience', 30)->default('all');   // all | pathway | active_plan | no_active_plan | selected
            $table->json('pathway_uuids')->nullable();
            $table->json('user_uuids')->nullable();
            $table->string('status', 20)->default('scheduled')->index(); // scheduled | sending | sent | failed
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('push_count')->default(0);
            $table->text('error')->nullable();
            $table->uuid('created_by_uuid')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcast_notifications');
    }
};
