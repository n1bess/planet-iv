<?php

declare(strict_types=1);

namespace MarsBattle\Controller;

use MarsBattle\Game\GameException;
use MarsBattle\Http\Context;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;

/** Nachrichten (Post-Ein/Ausgang, Berichte) und das Forum. */
final class CommunicationController extends Controller
{
    // ------------------------------------------------------------- Nachrichten

    public function compose(Request $request, Context $context): Response
    {
        $replyTo = $request->queryInt('antwort');
        $to = $request->query('an');
        $subject = '';
        if ($replyTo > 0) {
            $original = $this->app->messenger()->read($context->userId(), $replyTo);
            if ($original !== null && $original['sender_name'] !== null) {
                $to = (string) $original['sender_name'];
                $subject = mb_substr('Re: ' . preg_replace('/^(Re: )+/', '', (string) $original['subject']), 0, 50);
            }
        }

        return $this->game($context, 'game/messages/compose', 'Neue Nachricht', [
            'to' => $to,
            'subject' => $subject,
            'replyTo' => $replyTo,
        ]);
    }

    public function send(Request $request, Context $context): Response
    {
        try {
            $this->app->messenger()->send($context->userId(), $request->input('to'), $request->input('subject'), $request->input('body'));
        } catch (GameException $exception) {
            $this->app->session->flashInput(['to' => $request->input('to'), 'subject' => $request->input('subject'), 'body' => $request->input('body')]);

            return $this->error('/game/messages/new', $exception->template(), $exception->params());
        }
        if ($request->inputInt('reply_to') > 0) {
            $this->app->messenger()->markReplied($context->userId(), $request->inputInt('reply_to'));
        }

        return $this->redirect('/game/messages/outbox', 'Die Nachricht wurde erfolgreich verschickt.');
    }

    public function box(string $box, string $title): callable
    {
        return function (Request $request, Context $context) use ($box, $title): Response {
            /** @var 'eingang'|'ausgang'|'berichte' $box */
            return $this->game($context, 'game/messages/box', $title, [
                'box' => $box,
                'result' => $this->app->messenger()->box($context->userId(), $box, $request->queryInt('seite', 1)),
                'page' => max(1, $request->queryInt('seite', 1)),
            ]);
        };
    }

    public function show(Request $request, Context $context): Response
    {
        $message = $this->app->messenger()->read($context->userId(), $request->paramInt('id'));
        if ($message === null) {
            return $this->error('/game/messages/inbox', 'Du bist nicht berechtigt, diese Nachricht zu lesen!');
        }

        return $this->game($context, 'game/messages/show', 'Nachricht', [
            'message' => $message,
            'incoming' => (int) $message['recipient_id'] === $context->userId(),
        ]);
    }

    public function delete(Request $request, Context $context): Response
    {
        $ids = $request->intList('ids');
        $this->app->messenger()->delete($context->userId(), $ids);
        $back = $request->input('_back');

        return $this->redirect(str_starts_with($back, '/game/messages') ? $back : '/game/messages/inbox', 'Die Nachrichten wurden gelöscht.');
    }

    // ------------------------------------------------------------------- Forum

    public function forum(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/forum/index', 'Forum', [
            'categories' => $this->app->forum()->index($context->userId()),
        ]);
    }

    public function board(Request $request, Context $context): Response
    {
        $boardId = $request->paramInt('id');
        $forum = $this->app->forum();
        // Filter "nur meine Sprache" / "alle" (Standard: alle) – bleibt für die Sitzung gespeichert.
        $filter = $request->query('sprache');
        if (in_array($filter, ['meine', 'alle'], true)) {
            $this->app->session->set('forum_filter', $filter);
        }
        $filter = $this->app->session->get('forum_filter') === 'meine' ? 'meine' : 'alle';
        $language = $filter === 'meine' ? \MarsBattle\I18n\Translator::current()->locale() : null;

        return $this->game($context, 'game/forum/board', 'Forum', [
            'board' => $forum->board($boardId),
            'result' => $forum->threads($context->userId(), $boardId, $request->queryInt('seite', 1), $language),
            'filter' => $filter,
        ]);
    }

    public function thread(Request $request, Context $context): Response
    {
        $forum = $this->app->forum();
        $thread = $forum->thread($request->paramInt('id'));
        $page = $request->query('seite') === 'letzte' ? PHP_INT_MAX : $request->queryInt('seite', 1);

        return $this->game($context, 'game/forum/thread', 'Forum', [
            'thread' => $thread,
            'board' => $forum->board((int) $thread['board_id']),
            'result' => $forum->posts($context->userId(), (int) $thread['id'], $page),
        ]);
    }

    public function newThreadForm(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/forum/new_thread', 'Neues Thema', [
            'board' => $this->app->forum()->board($request->paramInt('id')),
        ]);
    }

    public function createThread(Request $request, Context $context): Response
    {
        $boardId = $request->paramInt('id');
        try {
            $threadId = $this->app->forum()->createThread($context->userId(), $boardId, $request->input('title'), $request->input('body'), $request->input('language', \MarsBattle\I18n\Translator::current()->locale()));
        } catch (GameException $exception) {
            $this->app->session->flashInput(['title' => $request->input('title'), 'body' => $request->input('body'), 'language' => $request->input('language')]);

            return $this->error('/game/forum/' . $boardId . '/new', $exception->template(), $exception->params());
        }

        return $this->redirect('/game/forum/thread/' . $threadId);
    }

    public function reply(Request $request, Context $context): Response
    {
        $threadId = $request->paramInt('id');
        $this->app->forum()->reply($context->userId(), $threadId, $request->input('body'));

        return Response::redirect('/game/forum/thread/' . $threadId . '?seite=letzte');
    }

    public function editForm(Request $request, Context $context): Response
    {
        return $this->game($context, 'game/forum/edit', 'Beitrag bearbeiten', [
            'post' => $this->app->forum()->postForEdit($context->userId(), $request->paramInt('id')),
        ]);
    }

    public function edit(Request $request, Context $context): Response
    {
        $threadId = $this->app->forum()->edit($context->userId(), $request->paramInt('id'), $request->input('body'));

        return $this->redirect('/game/forum/thread/' . $threadId, 'Der Beitrag wurde gespeichert.');
    }

    public function deletePost(Request $request, Context $context): Response
    {
        $threadId = $this->app->forum()->delete($context->userId(), $request->paramInt('id'));

        return $this->redirect($threadId > 0 ? '/game/forum/thread/' . $threadId : '/game/forum', 'Der Beitrag wurde gelöscht.');
    }

    public function report(Request $request, Context $context): Response
    {
        $threadId = $this->app->forum()->report($context->userId(), $request->paramInt('id'));

        return $this->redirect('/game/forum/thread/' . $threadId, 'Der Beitrag wurde gemeldet.');
    }

    public function threadLanguage(Request $request, Context $context): Response
    {
        $threadId = $request->paramInt('id');
        $this->app->forum()->setLanguage($context->userId(), $threadId, $request->input('language'));

        return $this->redirect('/game/forum/thread/' . $threadId, 'Das Thema wurde aktualisiert.');
    }

    public function moderate(Request $request, Context $context): Response
    {
        $action = $request->input('action');
        if (!in_array($action, ['sperren', 'entsperren', 'erledigt', 'offen'], true)) {
            return $this->notFound();
        }
        $threadId = $request->paramInt('id');
        $this->app->forum()->moderate($context->userId(), $threadId, $action);

        return $this->redirect('/game/forum/thread/' . $threadId, 'Das Thema wurde aktualisiert.');
    }
}
