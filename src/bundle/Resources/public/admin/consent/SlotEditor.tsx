import React, { useEffect, useRef } from 'react';

import { TextField } from '@masilia-admin-kit/Field';
import { messageFor } from '@masilia-admin-kit/http';
import type { FieldProblem } from '@masilia-admin-kit/http';
import { Button } from '@masilia-admin-kit/ids';
import type { TextSlot } from '../../front/types/consent.types';
import { TextAreaField } from './controls';
import { t } from './messages';
import { setSlot, slotValue } from './preview';
import type { SiteDocument } from './types';

/** The texts that run over several lines. */
const MULTILINE = ['text', 'intro'];

/** What a text is called, to say which one is being edited. */
export function slotLabel(slot: TextSlot): string {
    return slot.kind === 'text' ? t(`text.${slot.key}`) : t(slot.key === 'name' ? 'slot.category.name' : 'slot.category.description');
}

/** Where the validator reports a problem with a slot. */
export function slotProblemPath(doc: SiteDocument, language: string, slot: TextSlot): string {
    return slot.kind === 'text' ? `texts.${language}.${slot.key}` : `categories.${doc.categories.findIndex((c) => c.identifier === slot.id)}.texts`;
}

interface SlotEditorProps {
    slot: TextSlot;
    doc: SiteDocument;
    language: string;
    problems: FieldProblem[];
    disabled: boolean;
    /** Where it sits in the preview */
    left: number;
    top: number;
    onChange: (doc: SiteDocument) => void;
    onClose: () => void;
}

/**
 * The window that edits one text of the preview, next to the text. What is typed is in the preview at once. The link to the policy
 * also asks for its address; the close button, which has no text to see, says it is read aloud.
 */
export function SlotEditor({ slot, doc, language, problems, disabled, left, top, onChange, onClose }: SlotEditorProps): React.ReactElement {
    const box = useRef<HTMLDivElement>(null);
    const key = slot.key;
    const multiline = slot.kind === 'category' ? slot.key === 'description' : MULTILINE.includes(slot.key);
    const error = messageFor(problems, slotProblemPath(doc, language, slot));
    const label = slotLabel(slot);

    useEffect(() => {
        box.current?.querySelector<HTMLElement>('input, textarea')?.focus();
        // set up for a text; another text opens another editor
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [slot.kind, slot.key, slot.kind === 'category' ? slot.id : '']);

    const write = (value: string): void => onChange(setSlot(doc, language, slot, value));

    return (
        <div
            ref={box}
            className="masilia-consent-slot-editor"
            role="dialog"
            aria-label={label}
            style={{ left, top }}
            onKeyDown={(event) => {
                if (event.key === 'Escape' || (event.key === 'Enter' && !multiline && (event.target as HTMLElement).tagName === 'INPUT')) {
                    event.stopPropagation();
                    onClose();
                }
            }}
        >
            {multiline ? (
                <TextAreaField label={label} value={slotValue(doc, language, slot)} disabled={disabled} error={error} onChange={write} />
            ) : (
                <TextField
                    label={label}
                    value={slotValue(doc, language, slot)}
                    disabled={disabled}
                    error={error}
                    hint={key === 'close' ? t('slot.close.hint') : undefined}
                    onChange={write}
                />
            )}
            {slot.kind === 'text' && slot.key === 'policy_label' ? (
                <TextField
                    label={t('text.policy_url')}
                    type="url"
                    value={slotValue(doc, language, { kind: 'text', key: 'policy_url' })}
                    disabled={disabled}
                    error={messageFor(problems, `texts.${language}.policy_url`)}
                    onChange={(value) => onChange(setSlot(doc, language, { kind: 'text', key: 'policy_url' }, value))}
                />
            ) : null}
            <div className="masilia-consent-slot-editor__actions">
                <Button type="secondary" size="small" onClick={onClose}>{t('slot.done')}</Button>
            </div>
        </div>
    );
}
