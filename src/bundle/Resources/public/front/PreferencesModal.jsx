import React, { useEffect, useRef, useState } from 'react';

import { allChoices, initialChoices } from './core.mjs';
import { nextTab, toggleChoice } from './state.mjs';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';
const OVERVIEW = 'overview';

function CategoryToggle({ category, checked, texts, onToggle }) {
    return (
        <div className="masilia-consent-category">
            <div className="masilia-consent-category__header">
                <div className="masilia-consent-category__info">
                    <h3 className="masilia-consent-category__name">
                        {category.name}
                        {category.required ? <span className="masilia-consent-category__badge">{texts.required || 'Required'}</span> : null}
                    </h3>
                    <p className="masilia-consent-category__description">{category.description}</p>
                </div>
                <label className="masilia-consent-toggle">
                    <input type="checkbox" checked={checked} disabled={category.required} onChange={onToggle} aria-label={category.name} />
                    <span className="masilia-consent-toggle__slider" />
                </label>
            </div>
        </div>
    );
}

function CategoryDetails({ category, texts }) {
    const cookies = category.cookies || [];

    return (
        <div className="masilia-consent-details">
            <h3 className="masilia-consent-details__title">{category.name}</h3>
            <p className="masilia-consent-details__description">{category.description}</p>
            {cookies.length > 0 ? (
                <div className="masilia-consent-details__cookies">
                    <h4 className="masilia-consent-details__subtitle">{texts.cookies_used || 'Cookies used'}</h4>
                    <div className="masilia-consent-details__table">
                        <table>
                            <thead>
                                <tr>
                                    <th>{texts.col_name || 'Name'}</th>
                                    <th>{texts.col_provider || 'Provider'}</th>
                                    <th>{texts.col_purpose || 'Purpose'}</th>
                                    <th>{texts.col_expiry || 'Expiry'}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {cookies.map((cookie, index) => (
                                    <tr key={`${cookie.provider}:${cookie.name}:${index}`}>
                                        <td><code>{cookie.name}</code></td>
                                        <td>{cookie.provider}</td>
                                        <td>{cookie.purpose}</td>
                                        <td>{cookie.expiry}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            ) : null}
        </div>
    );
}

/** The panel of preferences of the old bundle: an overview with one toggle per category, a tab per category with its cookies. */
export function PreferencesModal({ config, choices, onClose, onSave }) {
    const { categories, texts, dir } = config;
    const [selected, setSelected] = useState(() => choices ?? initialChoices(categories));
    const [active, setActive] = useState(OVERVIEW);
    const dialog = useRef(null);
    const tabs = useRef({});
    const ids = [OVERVIEW, ...categories.map((c) => c.id)];

    useEffect(() => {
        const opener = document.activeElement;
        const first = dialog.current && dialog.current.querySelector(FOCUSABLE);
        if (first) first.focus();

        return () => {
            // The button that opened the panel is gone when the banner closed with it: the link that reopens the panel is the next best place.
            const back = opener && opener.isConnected ? opener : document.querySelector('[data-masilia-consent-open]');
            if (back && back.focus) back.focus();
        };
    }, []);

    const onKeyDown = (event) => {
        if (event.key === 'Escape') {
            onClose();

            return;
        }
        if (event.key !== 'Tab') return;
        const items = [...dialog.current.querySelectorAll(FOCUSABLE)];
        const first = items[0];
        const last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    };

    const onTabKey = (event) => {
        const next = nextTab(ids, active, event.key, dir);
        if (next === null) return;
        event.preventDefault();
        setActive(next);
        if (tabs.current[next]) tabs.current[next].focus();
    };

    const category = categories.find((c) => c.id === active);

    return (
        <div className="masilia-consent-modal-overlay" onClick={onClose} onKeyDown={onKeyDown} role="presentation">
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
                        const label = id === OVERVIEW ? (texts.overview || 'Overview') : categories.find((c) => c.id === id).name;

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
                    <div role="tabpanel" id={`masilia-consent-panel-${active}`} aria-labelledby={`masilia-consent-tab-${active}`} className="masilia-consent-modal__panel">
                        {category === undefined ? (
                            <>
                                {texts.intro ? <p className="masilia-consent-modal__description">{texts.intro}</p> : null}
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
                    <button type="button" className="masilia-consent-modal__button masilia-consent-modal__button--secondary" onClick={() => onSave(allChoices(categories, false))}>{texts.reject}</button>
                    <button type="button" className="masilia-consent-modal__button masilia-consent-modal__button--tertiary" onClick={() => onSave(allChoices(categories, true))}>{texts.accept}</button>
                    <button type="button" className="masilia-consent-modal__button masilia-consent-modal__button--primary" onClick={() => onSave(selected)}>{texts.save}</button>
                </div>
            </div>
        </div>
    );
}
