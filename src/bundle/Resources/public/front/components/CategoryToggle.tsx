import React from 'react';

import type { Category, RenderText, Texts } from '../types/consent.types';
import { plainText } from './slots';

interface CategoryToggleProps {
    category: Category;
    checked: boolean;
    texts: Texts;
    onToggle: () => void;
    renderText?: RenderText;
}

/** A category of the overview: its name (with the "required" badge), what it is, and its switch. */
export function CategoryToggle({ category, checked, texts, onToggle, renderText = plainText }: CategoryToggleProps) {
    return (
        <div className="masilia-consent-category">
            <div className="masilia-consent-category__header">
                <div className="masilia-consent-category__info">
                    <h3 className="masilia-consent-category__name">
                        {renderText({ kind: 'category', id: category.id, key: 'name' }, category.name)}
                        {category.required ? <span className="masilia-consent-category__badge">{renderText({ kind: 'text', key: 'required' }, texts.required || 'Required')}</span> : null}
                    </h3>
                    <p className="masilia-consent-category__description">{renderText({ kind: 'category', id: category.id, key: 'description' }, category.description)}</p>
                </div>
                <label className="masilia-consent-toggle">
                    <input type="checkbox" checked={checked} disabled={category.required} onChange={onToggle} aria-label={category.name} />
                    <span className="masilia-consent-toggle__slider" />
                </label>
            </div>
        </div>
    );
}
