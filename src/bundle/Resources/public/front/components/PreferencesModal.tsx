import { useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';

import { useFocusTrap } from '../hooks/useFocusTrap';
import { allChoices, initialChoices, toggleChoice } from '../state/choices';
import { nextTab } from '../state/tabs';
import type { Choices, ConsentConfig } from '../types/consent.types';
import { CategoryDetails } from './CategoryDetails';
import { CategoryToggle } from './CategoryToggle';

const OVERVIEW = 'overview';

interface PreferencesModalProps {
    config: ConsentConfig;
    choices: Choices | null;
    onClose: () => void;
    onSave: (choices: Choices) => void;
}

/** The panel of preferences: an overview with one switch per category, a tab per category with its cookies. */
export function PreferencesModal({ config, choices, onClose, onSave }: PreferencesModalProps) {
    const { categories, texts, dir } = config;
    const emphasis = config.style.emphasis || 'equal';
    const [selected, setSelected] = useState<Choices>(() => choices ?? initialChoices(categories));
    const [active, setActive] = useState(OVERVIEW);
    const dialog = useRef<HTMLDivElement>(null);
    const tabs = useRef<Record<string, HTMLButtonElement | null>>({});
    const ids = [OVERVIEW, ...categories.map((c) => c.id)];
    useFocusTrap(dialog, onClose);

    const onTabKey = (event: KeyboardEvent<HTMLDivElement>): void => {
        const next = nextTab(ids, active, event.key, dir);
        if (next === null) {
            return;
        }
        event.preventDefault();
        setActive(next);
        tabs.current[next]?.focus();
    };

    const category = categories.find((c) => c.id === active);

    return (
        <div className="masilia-consent-modal-overlay" onClick={onClose} role="presentation">
            <div
                ref={dialog}
                className="masilia-consent-modal"
                role="dialog"
                aria-modal="true"
                aria-labelledby="masilia-consent-modal-title"
                onClick={(event) => event.stopPropagation()}
            >
                <div className="masilia-consent-modal__header">
                    <h2 id="masilia-consent-modal-title" className="masilia-consent-modal__title">{texts.manage}</h2>
                    <button type="button" className="masilia-consent-modal__close" onClick={onClose} aria-label={texts.close || 'Close'}>
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                            <path d="M18 6L6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div className="masilia-consent-modal__tabs" role="tablist" onKeyDown={onTabKey}>
                    {ids.map((id) => {
                        const label = id === OVERVIEW ? (texts.overview || 'Overview') : (categories.find((c) => c.id === id)?.name ?? id);

                        return (
                            <button
                                key={id}
                                ref={(element) => { tabs.current[id] = element; }}
                                type="button"
                                role="tab"
                                id={`masilia-consent-tab-${id}`}
                                aria-selected={active === id}
                                tabIndex={active === id ? 0 : -1}
                                className={`masilia-consent-modal__tab${active === id ? ' masilia-consent-modal__tab--active' : ''}`}
                                onClick={() => setActive(id)}
                            >
                                {label}
                            </button>
                        );
                    })}
                </div>

                <div className="masilia-consent-modal__content">
                    <div role="tabpanel" aria-labelledby={`masilia-consent-tab-${active}`} className="masilia-consent-modal__panel">
                        {category === undefined ? (
                            <>
                                {texts.intro ? (
                                    <p className="masilia-consent-modal__description">
                                        {texts.intro}
                                        {texts.policy_url ? <> <a className="masilia-consent-banner__link" href={texts.policy_url}>{texts.policy_label || texts.policy_url}</a></> : null}
                                    </p>
                                ) : null}
                                <div className="masilia-consent-modal__categories">
                                    {categories.map((c) => (
                                        <CategoryToggle
                                            key={c.id}
                                            category={c}
                                            texts={texts}
                                            checked={c.required || selected[c.id] === true}
                                            onToggle={() => setSelected((current) => toggleChoice(current, categories, c.id))}
                                        />
                                    ))}
                                </div>
                            </>
                        ) : (
                            <CategoryDetails category={category} texts={texts} />
                        )}
                    </div>
                </div>

                <div className="masilia-consent-modal__footer">
                    <button type="button" data-action="reject" className={`masilia-consent-modal__button masilia-consent-modal__button--${emphasis === 'accept' ? 'secondary' : 'tertiary'}`} onClick={() => onSave(allChoices(categories, false))}>{texts.reject}</button>
                    <button type="button" data-action="accept" className="masilia-consent-modal__button masilia-consent-modal__button--tertiary" onClick={() => onSave(allChoices(categories, true))}>{texts.accept}</button>
                    <button type="button" data-action="save" className="masilia-consent-modal__button masilia-consent-modal__button--primary" onClick={() => onSave(selected)}>{texts.save}</button>
                </div>
            </div>
        </div>
    );
}
