<?php

use Facades\Mpietrucha\Laravel\Essentials\Money\Models\Discount;
use Facades\Mpietrucha\Laravel\Essentials\Money\Models\Discount\Quota;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Quota::getTable(), static function (Blueprint $table): void {
            $table->id();

            $table->string('name')->nullable();
            $table->text('notes')->nullable();

            $table->unsignedTinyInteger('limit')->nullable();
            $table->unsignedTinyInteger('limit_used')->nullable();

            static::timestamps($table);
        });

        Schema::create(Discount::getTable(), static function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(Quota::getModel())->nullable()->index();

            $table->decimal('price', 10, 2)->nullable();
            $table->unsignedTinyInteger('discount_percentage')->nullable();

            Discount::getMorphName() |> $table->universalMorphs(...);

            static::timestamps($table);
        });
    }

    public function down(): void
    {
        Discount::getTable() |> Schema::dropIfExists(...);

        Quota::getTable() |> Schema::dropIfExists(...);
    }

    protected static function timestamps(Blueprint $table): void
    {
        $table->timestamp('active_from')->nullable();
        $table->timestamp('active_to')->nullable();

        $table->timestamp('finished_at')->nullable();

        $table->softDeletes();
        $table->timestamps();
    }
};
