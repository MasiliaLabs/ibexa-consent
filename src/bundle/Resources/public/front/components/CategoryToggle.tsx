import type { Category, Texts } from '../types/consent.types';

interface CategoryToggleProps {
    category: Category;
    checked: boolean;
    texts: Texts;
    onToggle: () => void;
}

/** A category of the overview: its name (with the "required" badge), what it is, and its switch. */
export function CategoryToggle({ category, checked, texts, onToggle }: CategoryToggleProps) {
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
