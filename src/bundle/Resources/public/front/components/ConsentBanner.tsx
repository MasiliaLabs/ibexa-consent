import type { Texts } from '../types/consent.types';

interface ConsentBannerProps {
    texts: Texts;
    position: string;
    layout: string;
    /** `equal`: "reject" is drawn like "accept"; `accept`: only "accept" is the main button */
    emphasis: string;
    onAccept: () => void;
    onReject: () => void;
    onCustomize: () => void;
}

/** The banner: icon, title, text, the link to the policy, and the three actions (reject, customize, accept). */
export function ConsentBanner({ texts, position, layout, emphasis, onAccept, onReject, onCustomize }: ConsentBannerProps) {
    const reject = emphasis === 'accept' ? 'secondary' : 'primary';

    return (
        <div
            className={`masilia-consent-banner masilia-consent-banner--${position} masilia-consent-banner--${layout}`}
            role="dialog"
            aria-labelledby="masilia-consent-title"
            aria-describedby="masilia-consent-description"
        >
            <div className="masilia-consent-banner__container">
                <div className="masilia-consent-banner__content">
                    <div className="masilia-consent-banner__icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z" />
                        </svg>
                    </div>
                    <div className="masilia-consent-banner__text">
                        <h2 id="masilia-consent-title" className="masilia-consent-banner__title">{texts.title}</h2>
                        <p id="masilia-consent-description" className="masilia-consent-banner__description">
                            {texts.text}
                            {texts.policy_url ? <> <a className="masilia-consent-banner__link" href={texts.policy_url}>{texts.policy_label || texts.policy_url}</a></> : null}
                        </p>
                    </div>
                </div>
                <div className="masilia-consent-banner__actions">
                    <button type="button" data-action="reject" className={`masilia-consent-banner__button masilia-consent-banner__button--${reject}`} onClick={onReject}>{texts.reject}</button>
                    {texts.customize ? (
                        <button type="button" data-action="customize" className="masilia-consent-banner__button masilia-consent-banner__button--tertiary" onClick={onCustomize}>{texts.customize}</button>
                    ) : null}
                    <button type="button" data-action="accept" className="masilia-consent-banner__button masilia-consent-banner__button--primary" onClick={onAccept}>{texts.accept}</button>
                </div>
            </div>
        </div>
    );
}
