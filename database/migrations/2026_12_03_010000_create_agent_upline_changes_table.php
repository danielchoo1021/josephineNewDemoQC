<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * History of "Change Upline" done from the admin agent / member list.
     * agent_code holds the agent or member code that was moved.
     */
    public function up()
    {
        if (Schema::hasTable('agent_upline_changes')) {
            return;
        }

        Schema::create('agent_upline_changes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('agent_code', 191)->index();
            $table->string('old_upline', 191)->nullable();
            $table->string('new_upline', 191)->nullable();
            $table->unsignedInteger('affected_downlines')->default(0);
            $table->string('changed_by', 191)->nullable();
            $table->string('changed_by_name', 191)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('agent_upline_changes');
    }
};
