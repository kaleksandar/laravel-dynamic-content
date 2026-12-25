import { useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import SelectInput from './fields/select-input';
import { toHandle } from './handle';
import { t } from './i18n';
import Textarea from './textarea';
import { Trans } from './trans';
import type {
    CollectionField,
    FieldOption,
    FieldSettingMeta,
    FieldSettingValue,
    FieldTypeMeta,
    ValidationRuleMeta,
} from './types';
import ValidationRulesInput from './validation-rules-input';
import type { SelectedRule } from './validation-rules-input';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { store, update } from '@/routes/dynamic-content/fields';

type Settings = Record<string, FieldSettingValue>;

type FieldValues = {
    name: string;
    handle: string;
    instructions: string;
    type: string;
    settings: Settings;
    multiple: boolean;
    options: FieldOption[];
    default: string;
    validation: SelectedRule[];
};

type Props = {
    collectionId: number;
    /** The field to edit, null to add one. */
    field: CollectionField | null;
    fieldTypes: FieldTypeMeta[];
    validationRules: ValidationRuleMeta[];
};

/** Settings of a type, keeping current values and filling in defaults. */
function settingsFor(
    type: FieldTypeMeta | undefined,
    current: Settings | null = null,
): Settings {
    return Object.fromEntries(
        (type?.settings ?? []).map((setting) => {
            const value = current?.[setting.key];

            if (setting.type === 'multiselect') {
                const chosen = Array.isArray(value)
                    ? value
                    : Array.isArray(setting.default)
                      ? setting.default
                      : [];

                return [
                    setting.key,
                    chosen.filter((v) =>
                        setting.options.some((o) => o.value === v),
                    ),
                ];
            }

            const valid =
                value !== undefined &&
                value !== null &&
                (setting.type !== 'select' ||
                    setting.options.some((o) => o.value === String(value)));

            return [
                setting.key,
                valid
                    ? value
                    : (setting.default ??
                      (setting.type === 'boolean' ? false : null)),
            ];
        }),
    );
}

function parseRule(rule: string): SelectedRule {
    const index = rule.indexOf(':');

    return index === -1
        ? { name: rule, parameters: '' }
        : { name: rule.slice(0, index), parameters: rule.slice(index + 1) };
}

function initialValues(
    field: CollectionField | null,
    fieldTypes: FieldTypeMeta[],
): FieldValues {
    const type = field
        ? fieldTypes.find((ft) => ft.key === field.type)
        : fieldTypes[0];

    return {
        name: field?.name ?? '',
        handle: field?.handle ?? '',
        instructions: field?.instructions ?? '',
        type: field?.type ?? type?.key ?? 'string',
        settings: settingsFor(type, field?.settings),
        multiple: field?.multiple ?? false,
        options: field?.options ?? [],
        default: field?.default ?? '',
        validation: (field?.validation ?? []).map(parseRule),
    };
}

/** One setting of a field type. */
function SettingInput({
    setting,
    value,
    onChange,
    error,
}: {
    setting: FieldSettingMeta;
    value: FieldSettingValue | undefined;
    onChange: (value: FieldSettingValue) => void;
    error?: string;
}) {
    const id = `field-setting-${setting.key}`;
    const text = value == null ? '' : String(value);

    return (
        <div className="grid gap-2">
            {setting.type === 'boolean' ? (
                <label className="flex items-center gap-3 text-sm sm:mt-7">
                    <Checkbox
                        checked={!!value}
                        onCheckedChange={(checked) =>
                            onChange(checked === true)
                        }
                    />
                    <span className="font-medium">{setting.label}</span>
                </label>
            ) : (
                <Label htmlFor={id}>{setting.label}</Label>
            )}

            {setting.type === 'multiselect' && (
                <SelectInput
                    id={id}
                    field={{
                        name: setting.label,
                        multiple: true,
                        options: setting.options,
                    }}
                    value={value}
                    invalid={!!error}
                    onChange={(next) => onChange(next ?? [])}
                />
            )}

            {setting.type === 'select' && (
                <Select value={text} onValueChange={onChange}>
                    <SelectTrigger id={id} className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {setting.options.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}

            {(setting.type === 'text' || setting.type === 'number') && (
                <Input
                    id={id}
                    type={setting.type}
                    step={setting.type === 'number' ? 'any' : undefined}
                    value={text}
                    required={setting.required}
                    onChange={(event) => onChange(event.target.value || null)}
                />
            )}

            {setting.help && (
                <p className="text-xs text-muted-foreground">{setting.help}</p>
            )}
            <InputError message={error} />
        </div>
    );
}

function FieldForm({
    collectionId,
    field,
    fieldTypes,
    validationRules,
    onClose,
}: Props & { onClose: () => void }) {
    const form = useForm<FieldValues>(() => initialValues(field, fieldTypes));
    const { data } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const [handleTouched, setHandleTouched] = useState(field !== null);

    const isEditing = field !== null;
    const type = fieldTypes.find((ft) => ft.key === data.type);

    /** An existing field cannot switch between single and multiple values. */
    const availableTypes = field
        ? fieldTypes.filter((ft) =>
              field.multiple ? ft.supports_multiple : !ft.always_multiple,
          )
        : fieldTypes;

    function change(changes: Partial<FieldValues>): void {
        form.setData((current) => ({ ...current, ...changes }));
    }

    function changeType(key: string): void {
        const next = fieldTypes.find((ft) => ft.key === key);
        let multiple = data.multiple;

        if (!isEditing) {
            if (next?.always_multiple) {
                multiple = true;
            } else if (!next?.supports_multiple || type?.always_multiple) {
                multiple = false;
            }
        }

        change({
            type: key,
            settings: settingsFor(next, data.settings),
            multiple,
            options:
                next?.supports_options && data.options.length === 0
                    ? [{ label: '', value: '' }]
                    : data.options,
        });
    }

    function changeOption(index: number, option: FieldOption): void {
        change({
            options: data.options.map((o, i) => (i === index ? option : o)),
        });
    }

    /** The value follows the label until it is changed. */
    function changeOptionLabel(index: number, label: string): void {
        const { label: oldLabel, value } = data.options[index];

        changeOption(index, {
            label,
            value:
                value === '' || value === toHandle(oldLabel)
                    ? toHandle(label)
                    : value,
        });
    }

    function submit(event: FormEvent): void {
        event.preventDefault();

        form.transform((values) => ({
            ...values,
            options: type?.supports_options ? values.options : [],
            validation: values.validation.map((rule) => {
                const parameters = rule.parameters.trim();

                return parameters === ''
                    ? rule.name
                    : `${rule.name}:${parameters}`;
            }),
        }));

        form.submit(
            field
                ? update({ collection: collectionId, field: field.id })
                : store(collectionId),
            { preserveScroll: true, onSuccess: onClose },
        );
    }

    return (
        <form className="space-y-5" onSubmit={submit}>
            <DialogHeader>
                <DialogTitle>
                    {field ? t('fields.edit') : t('fields.add')}
                </DialogTitle>
                <DialogDescription>
                    {t('fields.dialogDescription')}
                </DialogDescription>
            </DialogHeader>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="field-name">{t('common.name')}</Label>
                    <Input
                        id="field-name"
                        value={data.name}
                        required
                        onChange={({ target: { value: name } }) =>
                            change(
                                handleTouched
                                    ? { name }
                                    : { name, handle: toHandle(name) },
                            )
                        }
                    />
                    <InputError message={errors.name} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="field-handle">{t('common.handle')}</Label>
                    <Input
                        id="field-handle"
                        value={data.handle}
                        className="font-mono"
                        required
                        onChange={(event) => {
                            setHandleTouched(true);
                            change({ handle: event.target.value });
                        }}
                    />
                    <InputError message={errors.handle} />
                </div>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="field-instructions">
                    {t('fields.instructions')}
                </Label>
                <Textarea
                    id="field-instructions"
                    value={data.instructions}
                    rows={2}
                    placeholder={t('fields.instructionsPlaceholder')}
                    onChange={(event) =>
                        change({ instructions: event.target.value })
                    }
                />
                <InputError message={errors.instructions} />
            </div>

            <div className="grid items-start gap-4 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="field-type">{t('common.type')}</Label>
                    <Select value={data.type} onValueChange={changeType}>
                        <SelectTrigger id="field-type" className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {availableTypes.map((ft) => (
                                <SelectItem key={ft.key} value={ft.key}>
                                    {ft.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.type} />
                </div>

                {(type?.settings ?? []).map((setting) => (
                    <SettingInput
                        key={`${data.type}.${setting.key}`}
                        setting={setting}
                        value={data.settings[setting.key]}
                        error={errors[`settings.${setting.key}`]}
                        onChange={(value) =>
                            change({
                                settings: {
                                    ...data.settings,
                                    [setting.key]: value,
                                },
                            })
                        }
                    />
                ))}
            </div>

            {type?.supports_multiple && !type.always_multiple && (
                <label
                    className={cn(
                        'flex items-start gap-3 text-sm',
                        isEditing && 'cursor-not-allowed opacity-70',
                    )}
                >
                    <Checkbox
                        checked={data.multiple}
                        className="mt-0.5"
                        disabled={isEditing}
                        onCheckedChange={(checked) =>
                            change({ multiple: checked === true })
                        }
                    />
                    <span>
                        <span className="font-medium">
                            {t('fields.multipleValues')}
                        </span>
                        <span className="block text-muted-foreground">
                            {isEditing
                                ? t('fields.multipleFixed')
                                : t('fields.multipleHelp')}
                        </span>
                    </span>
                </label>
            )}

            {type?.supports_options && (
                <div className="grid gap-2">
                    <Label>{t('fields.options')}</Label>
                    {data.options.map((option, index) => (
                        <div key={index} className="flex items-center gap-2">
                            <Input
                                value={option.label}
                                placeholder={t('fields.optionLabel')}
                                onChange={(event) =>
                                    changeOptionLabel(index, event.target.value)
                                }
                            />
                            <Input
                                value={option.value}
                                placeholder={t('fields.optionValue')}
                                className="font-mono"
                                onChange={(event) =>
                                    changeOption(index, {
                                        ...option,
                                        value: event.target.value,
                                    })
                                }
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label={t('fields.removeOption')}
                                onClick={() =>
                                    change({
                                        options: data.options.filter(
                                            (_, i) => i !== index,
                                        ),
                                    })
                                }
                            >
                                <Trash2 />
                            </Button>
                        </div>
                    ))}
                    <div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                change({
                                    options: [
                                        ...data.options,
                                        { label: '', value: '' },
                                    ],
                                })
                            }
                        >
                            <Plus /> {t('fields.addOption')}
                        </Button>
                    </div>
                    <InputError message={errors.options} />
                    {Object.entries(errors)
                        .filter(([key]) => key.startsWith('options.'))
                        .map(([key, message]) => (
                            <InputError key={key} message={message} />
                        ))}
                </div>
            )}

            {data.type === 'toggle' ? (
                <label className="flex items-center gap-3 text-sm">
                    <Checkbox
                        // The default is stored as text; same truthy values as the server.
                        checked={['1', 'true', 'on', 'yes'].includes(
                            data.default.toLowerCase(),
                        )}
                        onCheckedChange={(checked) =>
                            change({ default: checked === true ? '1' : '' })
                        }
                    />
                    <span className="font-medium">
                        {t('fields.onByDefault')}
                    </span>
                </label>
            ) : (
                <div className="grid gap-2">
                    <Label htmlFor="field-default">
                        {t('fields.defaultValue')}
                    </Label>
                    <Input
                        id="field-default"
                        value={data.default}
                        onChange={(event) =>
                            change({ default: event.target.value })
                        }
                    />
                    {data.multiple && (
                        <p className="text-xs text-muted-foreground">
                            {t('fields.defaultMultipleHelp')}
                        </p>
                    )}
                    <InputError message={errors.default} />
                </div>
            )}

            <div className="grid gap-2">
                <Label htmlFor="field-validation">{t('fields.rules')}</Label>
                <ValidationRulesInput
                    id="field-validation"
                    value={data.validation}
                    rules={validationRules}
                    errors={errors}
                    onChange={(validation) => change({ validation })}
                />
                <p className="text-xs text-muted-foreground">
                    <Trans
                        message="fields.rulesHelp"
                        values={{ example: <code>max:3</code> }}
                    />
                </p>
                <InputError message={errors.validation} />
            </div>

            <DialogFooter className="gap-2">
                <Button type="button" variant="secondary" onClick={onClose}>
                    {t('common.cancel')}
                </Button>
                <Button type="submit" disabled={form.processing}>
                    {field ? t('fields.save') : t('fields.add')}
                </Button>
            </DialogFooter>
        </form>
    );
}

export default function FieldDialog({
    open,
    onOpenChange,
    ...props
}: Props & { open: boolean; onOpenChange: (open: boolean) => void }) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                {/* Only exists while the dialog is open, so it starts fresh every time. */}
                <FieldForm {...props} onClose={() => onOpenChange(false)} />
            </DialogContent>
        </Dialog>
    );
}
