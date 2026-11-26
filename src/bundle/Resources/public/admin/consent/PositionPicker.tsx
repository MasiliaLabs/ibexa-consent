import React, { useId } from 'react';

import { FieldFrame } from '@masilia-admin-kit/Field';

interface PositionOption<T extends string> {
    value: T;
    label: string;
}

interface PositionPickerProps<T extends string> {
    label: string;
    value: T;
    options: PositionOption<T>[];
    onChange: (value: T) => void;
    disabled?: boolean;
    error?: string;
}

/** Where the banner sits: each choice is a small page with the banner drawn where it will be. */
export function PositionPicker<T extends string>({ label, value, options, onChange, disabled, error }: PositionPickerProps<T>): React.ReactElement {
    const id = useId();

    return (
        <FieldFrame id={id} label={label} group error={error}>
            <div className="masilia-consent-pos">
                {options.map((option) => (
                    <label key={option.value} className={`masilia-consent-pos__item${value === option.value ? ' is-active' : ''}`}>
                        <input type="radio" name={id} value={option.value} checked={value === option.value} disabled={disabled} onChange={() => onChange(option.value)} />
                        <span className={`masilia-consent-pos__tile masilia-consent-pos__tile--${option.value}`} aria-hidden="true"><i /></span>
                        <span className="masilia-consent-pos__label">{option.label}</span>
                    </label>
                ))}
            </div>
        </FieldFrame>
    );
}
