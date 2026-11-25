import React, { useEffect, useMemo, useRef, useState } from 'react';
import type { CSSProperties } from 'react';

import { Button } from '@masilia-admin-kit/ids';
import { Notice } from '@masilia-admin-kit/Notice';
import { Section } from '@masilia-admin-kit/Section';
import { ConsentBanner } from '../../front/components/ConsentBanner';
import { PreferencesModal } from '../../front/components/PreferencesModal';
import { ReopenButton } from '../../front/components/ReopenButton';
import { readableOn } from '../../front/state/color';
import { safeAccent } from '../../front/state/tabs';
import type { ConsentConfig, RenderText, TextSlot } from '../../front/types/consent.types';
import { messageFor } from '@masilia-admin-kit/http';
import { Segmented } from './controls';
import { PageBackdrop, PreviewFrame } from './PreviewFrame';
import type { FrameClick, PreviewFrameHandle } from './PreviewFrame';
import { parseSlotKey, previewConfig, slotKey, slotValue } from './preview';
import { SettingsPopover } from './SettingsPopover';
import { slotLabel, slotProblemPath, SlotEditor } from './SlotEditor';
import { hasProblem, LanguageSelect, TextsForm } from './Tabs';
import type { TabProps } from './Tabs';
import { t } from './messages';

type View = 'banner' | 'panel' | 'reopen';

/** The width of the editor of a text: it must not run out of the preview. */
const EDITOR_WIDTH = 360;

interface Editing {
    slot: TextSlot;
    left: number;
    top: number;
}

/** What the visitor sees on a page: the banner, the panel, or the button that is left once he has chosen. */
function Stage({ config, view, renderText }: { config: ConsentConfig; view: View; renderText: RenderText }): React.ReactElement {
    const accent = safeAccent(config.style.accent);
    const style = accent === null ? undefined : ({ '--mc-accent': accent, '--mc-accent-fg': readableOn(accent) } as CSSProperties);
    const noop = (): void => undefined;

    return (
        <>
            <PageBackdrop />
            <div className="masilia-consent" data-theme={config.style.theme || 'light'} style={style}>
                <div className="masilia-consent-scope" lang={config.language} dir={config.dir}>
                    {view === 'banner' ? (
                        <ConsentBanner
                            texts={config.texts}
                            position={config.style.position || 'bottom'}
                            layout={config.style.layout || 'card'}
                            emphasis={config.style.emphasis || 'equal'}
                            onAccept={noop}
                            onReject={noop}
                            onCustomize={noop}
                            renderText={renderText}
                        />
                    ) : null}
                    {view === 'panel' ? <PreferencesModal config={config} choices={null} onClose={noop} onSave={noop} renderText={renderText} preview /> : null}
                    {view === 'reopen' && config.style.reopen !== 'none' ? <ReopenButton label={config.texts.manage || 'Cookies'} onClick={noop} /> : null}
                </div>
            </div>
        </>
    );
}

/**
 * The banner and the panel as a visitor gets them, drawn from the document being edited. A click on a text edits it where it is; the
 * settings (position, colours…) open in a window and change the preview as they are set. The form of every text stays below, folded.
 */
export function PreviewTab({ doc, language, problems, disabled, onChange, onLanguage, head }: TabProps & { head: string }): React.ReactElement {
    const [view, setView] = useState<View>('banner');
    const [mobile, setMobile] = useState(false);
    const [settings, setSettings] = useState(false);
    const [editing, setEditing] = useState<Editing | null>(null);
    const container = useRef<HTMLDivElement>(null);
    const handle = useRef<PreviewFrameHandle | null>(null);

    // an editor belongs to a text of a view and a language
    useEffect(() => setEditing(null), [view, language]);

    const renderText: RenderText = (slot, shown) => {
        const invalid = messageFor(problems, slotProblemPath(doc, language, slot)) !== undefined;

        return (
            <span
                data-slot={slotKey(slot)}
                data-empty={slotValue(doc, language, slot) === '' ? '' : undefined}
                data-invalid={invalid ? '' : undefined}
                role="button"
                tabIndex={0}
                title={t('slot.edit', { label: slotLabel(slot) })}
            >
                {shown}
            </span>
        );
    };
    const config = useMemo(() => previewConfig(doc, language, (slot) => `‹${slotLabel(slot)}›`), [doc, language]);

    const edit = (click: FrameClick | null): void => {
        const slot = click === null ? null : parseSlotKey(click.key);
        const frame = container.current?.querySelector('iframe');
        if (click === null || slot === null || !frame || container.current === null) {
            setEditing(null);

            return;
        }
        const left = Math.max(0, Math.min(frame.offsetLeft + click.rect.left, container.current.clientWidth - EDITOR_WIDTH - 8));
        setEditing({ slot, left, top: frame.offsetTop + click.rect.top + click.rect.height + 8 });
    };
    const closeEditor = (): void => {
        const slot = editing?.slot;
        setEditing(null);
        if (slot !== undefined) {
            handle.current?.focusSlot(slotKey(slot));
        }
    };

    return (
        <div className="masilia-consent-form masilia-consent-form--wide">
            <div className="masilia-consent-toolbar">
                <LanguageSelect doc={doc} language={language} onLanguage={onLanguage} />
                <Segmented
                    hideLabel
                    label={t('preview.view')}
                    value={view}
                    options={[{ value: 'banner', label: t('view.banner') }, { value: 'panel', label: t('view.panel') }, { value: 'reopen', label: t('view.reopen') }]}
                    onChange={setView}
                />
                <Segmented
                    hideLabel
                    label={t('preview.width')}
                    value={mobile ? 'mobile' : 'desktop'}
                    options={[{ value: 'desktop', label: t('width.desktop') }, { value: 'mobile', label: t('width.mobile') }]}
                    onChange={(value) => setMobile(value === 'mobile')}
                />
                <div className="masilia-consent-toolbar__end">
                    <Button type="secondary" size="small" icon="settings" extraAria={{ 'aria-expanded': settings }} onClick={() => setSettings((open) => !open)}>
                        {t('preview.settings')}
                    </Button>
                </div>
            </div>
            <Notice>{t('preview.help')}</Notice>
            {view === 'reopen' && doc.policy?.style.reopen === 'none' ? <Notice role="status">{t('preview.reopen_none')}</Notice> : null}
            {head === '' ? (
                <Notice role="status">{t('preview.not_built')}</Notice>
            ) : config === null ? null : (
                <div className="masilia-consent-preview" ref={container}>
                    <PreviewFrame head={head} mobile={mobile} title={t('preview.frame')} onEdit={edit} handle={handle}>
                        <Stage config={config} view={view} renderText={renderText} />
                    </PreviewFrame>
                    {settings ? <SettingsPopover doc={doc} problems={problems} disabled={disabled} onChange={onChange} onClose={() => setSettings(false)} /> : null}
                    {editing !== null ? (
                        <SlotEditor slot={editing.slot} doc={doc} language={language} problems={problems} disabled={disabled} left={editing.left} top={editing.top} onChange={onChange} onClose={closeEditor} />
                    ) : null}
                </div>
            )}
            <Section title={<strong>{t('preview.all_texts')}</strong>} open={hasProblem(problems, 'texts')}>
                <TextsForm doc={doc} language={language} problems={problems} disabled={disabled} onChange={onChange} />
            </Section>
        </div>
    );
}
