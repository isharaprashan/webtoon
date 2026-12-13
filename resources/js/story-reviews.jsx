import { createRoot } from 'react-dom/client';
import ReviewsSection from './components/ReviewsSection';
import { createApi, readProps } from './lib/api';

const el = document.getElementById('story-reviews-root');
if (el) {
    const props = readProps(el);
    createRoot(el).render(<ReviewsSection api={createApi(props.urls.api)} props={props} />);
}
