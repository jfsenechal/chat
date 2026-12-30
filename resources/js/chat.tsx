import type { ChatPayload } from '@laravel/converse-react';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import ChatPage from './pages/chat';

const root = document.getElementById('chat');

if (root) {
    const props = JSON.parse(root.dataset.props ?? '{}') as {
        chat: ChatPayload;
        newChatUrl: string;
        csrfToken: string;
    };

    createRoot(root).render(
        <StrictMode>
            <ChatPage {...props} />
        </StrictMode>,
    );
}
