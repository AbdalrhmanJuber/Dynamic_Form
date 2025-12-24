<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('schema');
            $table->timestamps();
          /* 'name' => 'Customer Discount Form',
          'schema' => [
            'fields' => [
              ['key'=>'customer_type','label'=>'Customer Type','type'=>'select','required'=>true,'options'=>['individual','company']],
              ['key'=>'company_name','label'=>'Company Name','type'=>'text','required'=>false],
              ['key'=>'age','label'=>'Age','type'=>'number','required'=>true,'min'=>0],
              ['key'=>'discount','label'=>'Discount %','type'=>'number','required'=>false,'min'=>0,'max'=>100],
            ],
            'rules' => [
              [
                'if' => ['all' => [['field'=>'customer_type','op'=>'eq','value'=>'company']]],
                'then' => [['action'=>'show','field'=>'company_name']],
                'else' => [['action'=>'hide','field'=>'company_name']],
              ],
              [
                'if' => ['all' => [['field'=>'age','op'=>'lt','value'=>18]]],
                'then' => [['action'=>'disable','field'=>'discount'], ['action'=>'set','field'=>'discount','value'=>null]],
                'else' => [['action'=>'enable','field'=>'discount']],
              ],
              [
                'if' => ['all' => [['field'=>'discount','op'=>'gt','value'=>20]]],
                'then' => [['action'=>'warn','field'=>'discount','message'=>'Discount above 20% requires approval.']],
              ],
            ],
            'messages' => [
              'customer_type.required' => 'Please choose a customer type.',
              'age.required' => 'Age is required.',
            ]
          ], */
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
