import { useCallback, useEffect, useState } from 'react';

/**
 * Open/close state for Focus Mode. Opening adds a history entry so the phone's
 * Back button (or browser Back) leaves focus mode instead of the page.
 */
export default function useFocusMode() {
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const onPop = () => setOpen(history.state?.tlFocus === true);
        window.addEventListener('popstate', onPop);
        return () => window.removeEventListener('popstate', onPop);
    }, []);

    const enter = useCallback(() => {
        history.pushState({ ...(history.state || {}), tlFocus: true }, '');
        setOpen(true);
    }, []);

    const exit = useCallback(() => {
        if (history.state?.tlFocus) history.back();
        else setOpen(false);
    }, []);

    return [open, enter, exit];
}
