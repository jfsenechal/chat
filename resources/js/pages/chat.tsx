import { Chat, type ChatPayload } from '@laravel/converse-react';
import { ChatComposer } from '../components/converse/chat-composer';
import { ChatMessage } from '../components/converse/chat-message';

type ChatPageProps = {
    chat: ChatPayload;
    newChatUrl: string;
    csrfToken: string;
};

const suggestions = [
    'Où acheter du pain au centre-ville ?',
    'Quels événements ce week-end ?',
    'Comment obtenir un permis de bâtir ?',
    'Quelles routes sont fermées cette semaine ?',
];

export default function ChatPage({ chat, newChatUrl, csrfToken }: ChatPageProps) {
    return (
        <Chat chat={chat}>
            {({
                messages,
                queued,
                streaming,
                error,
                can,
                approve,
                reject,
                decisions,
                cancel,
                retry,
                clearError,
                composer,
                waitingSeconds,
                errorCode,
            }) => (
                <div className="flex h-dvh flex-col">
                    <header className="mx-auto flex h-14 w-full max-w-3xl shrink-0 items-center justify-between px-4 text-sm">
                        <h1 className="font-semibold text-neutral-900 dark:text-neutral-100">
                            Assistant de Marche-en-Famenne
                        </h1>

                        {messages.length > 0 && (
                            <form action={newChatUrl} method="post">
                                <input type="hidden" name="_token" value={csrfToken} />
                                <button
                                    type="submit"
                                    className="inline-flex items-center gap-1.5 rounded-md px-2 py-1 font-medium text-neutral-500 outline-none hover:bg-neutral-100 hover:text-neutral-900 focus-visible:ring-[3px] focus-visible:ring-neutral-950/50 dark:hover:bg-neutral-800 dark:hover:text-neutral-100 dark:focus-visible:ring-neutral-300/50"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        className="size-4"
                                        aria-hidden="true"
                                    >
                                        <path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                        <path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z" />
                                    </svg>
                                    Nouvelle conversation
                                </button>
                            </form>
                        )}
                    </header>

                    <div
                        ref={composer.container}
                        role="log"
                        className="min-h-0 flex-1 scroll-pt-6 [scrollbar-gutter:stable_both-edges] overflow-y-auto"
                    >
                        <div className="mx-auto flex min-h-full w-full max-w-3xl flex-col gap-6 px-4 pt-2 pb-6">
                            {messages.length === 0 && (
                                <div className="my-auto flex flex-col items-center gap-4 text-center">
                                    <div className="flex flex-col gap-1">
                                        <h2 className="text-lg font-medium text-neutral-900 dark:text-neutral-100">
                                            Comment puis-je vous aider ?
                                        </h2>
                                        <p className="text-sm text-neutral-500">
                                            Commerces du bottin, services communaux, événements et publications légales de Marche-en-Famenne.
                                        </p>
                                    </div>

                                    <div className="flex flex-wrap justify-center gap-2">
                                        {suggestions.map((suggestion) => (
                                            <button
                                                key={suggestion}
                                                type="button"
                                                className="rounded-full border border-neutral-200 px-3 py-1.5 text-xs text-neutral-600 outline-none hover:bg-neutral-50 hover:text-neutral-900 focus-visible:ring-[3px] focus-visible:ring-neutral-950/50 dark:border-neutral-800 dark:text-neutral-400 dark:hover:bg-neutral-900 dark:hover:text-neutral-100 dark:focus-visible:ring-neutral-300/50"
                                                onClick={() => composer.submit(suggestion)}
                                            >
                                                {suggestion}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <div className="flex flex-col gap-6">
                                {messages.map((message, index) => (
                                    <ChatMessage
                                        key={message.key}
                                        message={message}
                                        isQueued={queued.some(({ id }) => id === message.id)}
                                        canApprove={can.approve}
                                        decisions={decisions}
                                        streaming={streaming}
                                        canRetry={can.retry && waitingSeconds === null && index === messages.length - 1}
                                        onApprove={approve}
                                        onReject={reject}
                                        onRetry={() => retry()}
                                    />
                                ))}
                            </div>

                            <div style={composer.spacerStyle} />
                        </div>
                    </div>

                    <footer className="mx-auto w-full max-w-3xl shrink-0 px-4 pb-4">
                        {error && errorCode !== 'rate_limited' && !messages[messages.length - 1]?.error && (
                            <div role="alert" className="mb-2 flex items-center gap-3 px-1 text-xs text-neutral-500">
                                <span className="text-red-600 dark:text-red-400">{error}</span>
                                <button
                                    type="button"
                                    className="rounded-sm font-medium underline underline-offset-2 outline-none hover:text-neutral-900 focus-visible:ring-[3px] focus-visible:ring-neutral-950/50 dark:hover:text-neutral-100 dark:focus-visible:ring-neutral-300/50"
                                    onClick={() => clearError()}
                                >
                                    Fermer
                                </button>
                            </div>
                        )}

                        {waitingSeconds !== null && (
                            <p className="mb-2 px-1 text-xs text-neutral-500 tabular-nums">
                                Trop de messages. Nouvel envoi dans {waitingSeconds} s.
                            </p>
                        )}

                        <ChatComposer composer={composer} streaming={streaming} onCancel={() => cancel()} />

                        <p className="mt-2 px-1 text-center text-xs text-neutral-400">
                            Les réponses sont générées par une IA à partir des données de la Ville. Vérifiez les informations importantes.
                        </p>
                    </footer>
                </div>
            )}
        </Chat>
    );
}
