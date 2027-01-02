<?php

namespace Tests\Unit\Services\Form;

use App\Models\ImutData;
use App\Models\ImutProfile;
use App\Modules\FormEngine\Models\FormTemplate;
use App\Modules\FormEngine\Services\FormSchemaBuilder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use ReflectionMethod;
use Tests\TestCase;

class FormSchemaBuilderTest extends TestCase
{
    public function test_build_form_schema_returns_expected_sections_for_editable_and_locked_states(): void
    {
        $editableSchema = FormSchemaBuilder::buildFormSchema(false);
        $lockedSchema = FormSchemaBuilder::buildFormSchema(true);

        $this->assertCount(3, $editableSchema);
        $this->assertCount(3, $lockedSchema);
        $this->assertInstanceOf(Section::class, $editableSchema[0]);
        $this->assertInstanceOf(Section::class, $editableSchema[2]);

        $fieldBuilderComponents = $editableSchema[2]->getChildComponents();
        $this->assertInstanceOf(Repeater::class, $fieldBuilderComponents[0]);
    }

    public function test_get_available_fields_for_condition_handles_null_key_and_orders_correctly(): void
    {
        $method = new ReflectionMethod(FormSchemaBuilder::class, 'getAvailableFieldsForCondition');
        $method->setAccessible(true);

        $fields = [
            ['field_key' => 'pertanyaan_1', 'field_label' => 'Pertanyaan 1', 'order_index' => 1],
            ['field_key' => 'pertanyaan_2', 'field_label' => 'Pertanyaan 2', 'order_index' => 2],
            ['field_key' => 'pertanyaan_3', 'field_label' => 'Pertanyaan 3', 'order_index' => 3],
        ];

        $this->assertSame([], $method->invoke(null, $fields, null));
        $this->assertSame([], $method->invoke(null, $fields, ''));
        $this->assertSame(
            ['pertanyaan_1' => 'Pertanyaan 1'],
            $method->invoke(null, $fields, 'pertanyaan_2')
        );
        $this->assertSame(
            ['pertanyaan_1' => 'Pertanyaan 1', 'pertanyaan_2' => 'Pertanyaan 2'],
            $method->invoke(null, $fields, 'pertanyaan_3')
        );
    }

    public function test_get_dependent_field_options_returns_options_for_matching_field(): void
    {
        $method = new ReflectionMethod(FormSchemaBuilder::class, 'getDependentFieldOptions');
        $method->setAccessible(true);

        $fields = [
            [
                'field_key' => 'status',
                'options' => [
                    ['value' => 'ya', 'label' => 'Ya'],
                    ['value' => 'tidak', 'label' => 'Tidak'],
                ],
            ],
        ];

        $this->assertSame([], $method->invoke(null, $fields, null));
        $this->assertSame(
            ['ya' => 'Ya', 'tidak' => 'Tidak'],
            $method->invoke(null, $fields, 'status')
        );
    }

    public function test_resolve_related_profile_handles_profile_and_template_models(): void
    {
        $method = new ReflectionMethod(FormSchemaBuilder::class, 'resolveRelatedProfile');
        $method->setAccessible(true);

        $profile = new ImutProfile(['version' => 'v1']);
        $profile->setRelation('imutData', new ImutData(['title' => 'Test IMUT']));

        $template = new FormTemplate(['title' => 'Template 1']);
        $template->setRelation('imutProfile', $profile);

        $this->assertNull($method->invoke(null, null));
        $this->assertSame($profile, $method->invoke(null, $profile));
        $this->assertSame($profile, $method->invoke(null, $template));
        // Second call hits per-request WeakMap cache and returns the same instance
        $this->assertSame($profile, $method->invoke(null, $template));
    }
}
