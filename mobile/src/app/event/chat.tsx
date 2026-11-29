import React, { useCallback, useEffect, useRef, useState } from 'react';
import { FlatList, KeyboardAvoidingView, Platform, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { showAlert } from '../../lib/sheet';
import { router, useLocalSearchParams } from 'expo-router';
import { api } from '../../lib/api';
import { Avatar, Screen } from '../../components/ui';
import { C } from '../../lib/theme';

type Msg = {
  id: number; mine: boolean; body: string; time: string; name: string; photo: string;
  pinned: boolean; host?: boolean; edited?: boolean; deleted?: boolean;
  reply?: { id: number; mine: boolean; name: string; body: string; kind?: string | null; deleted?: boolean } | null;
};

export default function EventChat() {
  const { id, title } = useLocalSearchParams<{ id: string; title?: string }>();
  
  const [items, setItems] = useState<Msg[]>([]);
  const [pinned, setPinned] = useState<Msg | null>(null);
  const [muted, setMuted] = useState(false);
  const [body, setBody] = useState('');
  const [isHost, setIsHost] = useState(false);
  const [sel, setSel] = useState<Set<number>>(new Set());
  const [editing, setEditing] = useState<Msg | null>(null);
  const [replying, setReplying] = useState<Msg | null>(null);
  const flat = useRef<FlatList<Msg>>(null);
  const lastId = useRef(0);

  const load = useCallback(async () => {
    try {
      const d = await api('event-chat', { id, after: lastId.current });
      if (d.items.length) {
        lastId.current = d.items[d.items.length - 1].id;
        setItems((old) => {
          const seen = new Set(old.map((m) => m.id));
          const fresh = d.items.filter((m: any) => !seen.has(m.id));
          return fresh.length ? [...old, ...fresh] : old;
        });
      }
      // Reflect edits/deletes on already-rendered bubbles (same contract as DMs).
      if (d.updates) {
        setItems((old) => old.map((m) => {
          const u = d.updates[m.id];
          if (!u) return m;
          const next = { ...m };
          if (u.deleted && !m.deleted) { next.deleted = true; next.body = ''; }
          else if (u.edited !== !!m.edited || u.body !== m.body) { next.edited = !!u.edited; next.body = u.body; }
          return next;
        }));
      }
      setPinned(d.pinned);
    } catch { /* not allowed / offline */ }
  }, [id]);

  useEffect(() => {
    load();
    api('event', { id }).then((d) => {
      setMuted(!!d.chatMuted);
      setIsHost(!!d.event.mine);
    }).catch(() => {});
    const t = setInterval(load, 3000);
    return () => clearInterval(t);
  }, [load, id]);

  const send = async () => {
    const b = body.trim();
    if (editing) {
      const mid = editing.id; setEditing(null); setBody('');
      try {
        await api('event-chat', {}, { id: Number(id), do: 'edit', mid, body: b });
        setItems((old) => old.map((m) => m.id === mid ? { ...m, body: b, edited: true } : m));
      } catch (e: any) { showAlert('Couldn’t edit', e.message); setEditing(editing); setBody(b); }
      return;
    }
    if (!b) return;
    setBody('');
    const rep = replying; setReplying(null);
    try {
      const d = await api('event-chat', {}, { id: Number(id), body: b, ...(rep ? { reply_to: rep.id } : {}) });
      lastId.current = d.message.id;
      setItems((old) => [...old, d.message]);
    } catch { setBody(b); }
  };

  const toggleSel = (m: Msg) => setSel((old) => {
    const next = new Set(old);
    if (next.has(m.id)) next.delete(m.id); else next.add(m.id);
    return next;
  });
  const editSel = () => {
    const m = items.find((x) => sel.has(x.id));
    if (!m) return;
    setEditing(m); setBody(m.body); setSel(new Set());
  };
  const delSel = () => {
    const chosen = items.filter((m) => sel.has(m.id));
    const allDeletable = chosen.length > 0 && chosen.every((m) => (m.mine || isHost) && !m.deleted);
    showAlert(`Delete ${sel.size} message${sel.size === 1 ? '' : 's'}?`, '', [
      { text: 'Cancel', style: 'cancel' as const },
      { text: 'Delete for me', onPress: () => delSelGo('me') },
      ...(allDeletable ? [{ text: 'Delete for everyone', style: 'destructive' as const, onPress: () => delSelGo('everyone') }] : []),
    ]);
  };
  const delSelGo = async (forWhom: 'me' | 'everyone') => {
    const ids = [...sel]; setSel(new Set());
    try {
      const d = await api('event-chat', {}, { id: Number(id), do: 'delete', for: forWhom, ids: ids.join(',') });
      if (forWhom === 'me') {
        const gone = new Set<number>(d.hidden ?? ids);
        setItems((old) => old.filter((m) => !gone.has(m.id)));
      } else {
        const gone = new Set<number>(d.deleted ?? []);
        setItems((old) => old.map((m) => gone.has(m.id) ? { ...m, deleted: true, body: '' } : m));
      }
    } catch (e: any) { showAlert('Couldn’t delete', e.message); }
  };

  const replySel = () => {
    const m = items.find((x) => sel.has(x.id));
    if (!m) return;
    setReplying(m); setEditing(null); setSel(new Set());
  };
  const repSel = () => {
    const m = items.find((x) => sel.has(x.id));
    if (!m) return;
    setSel(new Set());
    showAlert(`Report ${m.name}'s message?`, 'Tell us briefly what’s wrong.', [
      { text: 'Cancel', style: 'cancel' as const },
      ...['Spam', 'Harassment', 'Unsafe or harmful'].map((reason) => ({
        text: reason,
        onPress: async () => {
          try { await api('report', {}, { type: 'event_message', id: m.id, reason }); showAlert('Report sent', 'Thanks — we’ll review it.'); }
          catch (e: any) { showAlert('Couldn’t report', e.message); }
        },
      })),
    ]);
  };

  const pin = (m: Msg) => api('event-chat', {}, { id: Number(id), do: 'pin', mid: m.id }).then(load);
  const toggleMute = () => api('event-chat', {}, { id: Number(id), do: 'mute', on: !muted }).then(() => setMuted(!muted));

  const selecting = sel.size > 0;
  const selOne = sel.size === 1 ? items.find((x) => sel.has(x.id)) : undefined;
  const canEditSel = !!selOne && selOne.mine && !selOne.deleted && !!selOne.body;
  const canPinSel = isHost && !!selOne && !selOne.deleted;
  const canReplySel = !!selOne && !selOne.deleted;
  const canRepSel = !!selOne && !selOne.mine;

  return (
    <Screen pad={false} bottom>
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined} keyboardVerticalOffset={0}>
        <View style={s.head}>
          {selecting ? (
            <>
              <Pressable onPress={() => setSel(new Set())} hitSlop={10}><Text style={s.back}>✕</Text></Pressable>
              <Text style={s.headTitle}>{sel.size} selected</Text>
              <View style={{ flex: 1 }} />
              {canReplySel && <Pressable onPress={replySel} hitSlop={10}><Text style={{ fontSize: 18 }}>↩</Text></Pressable>}
              {canRepSel && <Pressable onPress={repSel} hitSlop={10}><Text style={{ fontSize: 18 }}>⚑</Text></Pressable>}
              {canPinSel && <Pressable onPress={() => { if (selOne) pin(selOne); setSel(new Set()); }} hitSlop={10}><Text style={{ fontSize: 18 }}>📌</Text></Pressable>}
              {canEditSel && <Pressable onPress={editSel} hitSlop={10}><Text style={{ fontSize: 18 }}>✏️</Text></Pressable>}
              <Pressable onPress={delSel} hitSlop={10}><Text style={{ fontSize: 18 }}>🗑</Text></Pressable>
            </>
          ) : (
            <>
              <Pressable onPress={() => router.back()}><Text style={s.back}>‹</Text></Pressable>
              <View style={{ flex: 1 }}>
                <Text style={s.headTitle} numberOfLines={1}>{title || 'Event chat'}</Text>
              </View>
              <Pressable onPress={toggleMute}><Text style={{ fontSize: 18 }}>{muted ? '🔕' : '🔔'}</Text></Pressable>
            </>
          )}
        </View>
        {pinned && (
          <Pressable style={s.pinned} onLongPress={() => isHost && api('event-chat', {}, { id: Number(id), do: 'unpin', mid: pinned.id }).then(load)}>
            <Text numberOfLines={1} style={{ color: C.ink }}>📌 {pinned.body}</Text>
          </Pressable>
        )}
        <FlatList
          ref={flat}
          data={items} inverted={false}
          onScrollToIndexFailed={({ averageItemLength, index }) => {
            flat.current?.scrollToOffset({ offset: (averageItemLength || 60) * index });
            setTimeout(() => flat.current?.scrollToIndex({ index, viewPosition: 0.5 }), 100);
          }}
          keyExtractor={(m) => String(m.id)}
          contentContainerStyle={{ padding: 12 }}
          onContentSizeChange={() => {}}
          renderItem={({ item: m }) => (
            <Pressable
              onLongPress={() => { if (!selecting) setSel(new Set([m.id])); }}
              onPress={() => { if (selecting) toggleSel(m); }}
              delayLongPress={350}
              style={[s.row, m.mine && { justifyContent: 'flex-end' }, sel.has(m.id) && s.rowSel]}>
              {!m.mine && <Avatar photo={m.photo} name={m.name} size={28} />}
              <View style={[s.bubble, m.mine ? s.mine : s.theirs]}>
                {!m.mine && !m.deleted && (
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                    <Text style={s.sender}>{m.name}</Text>
                    {!!m.host && <Text style={s.orgtag}>Event organizer</Text>}
                  </View>
                )}
                {m.deleted
                  ? <Text style={[s.delTxt, m.mine ? s.mineTxt : s.theirTxt]}>🚫 This message was deleted</Text>
                  : (
                    <>
                      {m.reply && (
                        <Pressable onPress={() => {
                          const idx = items.findIndex((x) => x.id === m.reply!.id);
                          if (idx >= 0) flat.current?.scrollToIndex({ index: idx, viewPosition: 0.5 });
                        }} style={[s.quote, m.mine ? s.quoteMine : s.quoteTheirs]}>
                          <Text numberOfLines={1} style={[s.quoteName, m.mine ? s.quoteTxtMine : s.quoteNameTheirs]}>
                            {m.reply.mine ? 'You' : m.reply.name}
                          </Text>
                          <Text numberOfLines={2} style={[s.quoteBody, m.mine ? s.quoteTxtMine : s.quoteBodyTheirs]}>
                            {m.reply.deleted ? '🚫 deleted' : (m.reply.body || '…')}
                          </Text>
                        </Pressable>
                      )}
                      <Text style={m.mine ? s.mineTxt : s.theirTxt}>{m.body}</Text>
                    </>
                  )}
                <Text style={s.time}>{m.time}{m.edited ? ' · edited' : ''}</Text>
              </View>
            </Pressable>
          )}
        />
        {replying && (
          <View style={s.editBar}>
            <Text style={s.replyArrow}>↩</Text>
            <View style={{ flex: 1, minWidth: 0, borderLeftWidth: 3, borderLeftColor: C.accent, paddingLeft: 8 }}>
              <Text numberOfLines={1} style={[s.editTxt, { fontWeight: '700' }]}>
                {replying.mine ? 'You' : replying.name}
              </Text>
              <Text numberOfLines={1} style={s.editTxt}>{replying.body || '…'}</Text>
            </View>
            <Pressable onPress={() => setReplying(null)} hitSlop={8}>
              <Text style={{ color: C.soft, fontSize: 15, fontWeight: '700' }}>✕</Text>
            </Pressable>
          </View>
        )}
        {editing && (
          <View style={s.editBar}>
            <Text style={s.editTxt}>✏️ Editing message</Text>
            <Pressable onPress={() => { setEditing(null); setBody(''); }} hitSlop={8}>
              <Text style={{ color: C.soft, fontSize: 15, fontWeight: '700' }}>✕</Text>
            </Pressable>
          </View>
        )}
        <View style={s.composer}>
          <TextInput
            style={s.input} value={body} onChangeText={setBody}
            placeholder="Message…" placeholderTextColor={C.soft}
            onSubmitEditing={send} returnKeyType="send" />
          <Pressable onPress={send} style={s.send}><Text style={{ color: '#fff', fontWeight: '700' }}>➤</Text></Pressable>
        </View>
      </KeyboardAvoidingView>
    </Screen>
  );
}

const s = StyleSheet.create({
  head: { flexDirection: 'row', alignItems: 'center', padding: 12, gap: 10, borderBottomWidth: 1, borderBottomColor: C.line },
  back: { fontSize: 26, color: C.green, marginTop: -4 },
  headTitle: { fontWeight: '700', color: C.ink, fontSize: 16 },
  pinned: { backgroundColor: '#fdf3e4', padding: 8, paddingHorizontal: 14 },
  row: { flexDirection: 'row', marginBottom: 8, alignItems: 'flex-end', gap: 8 },
  rowSel: { backgroundColor: C.accent + '1f', borderRadius: 14 },
  delTxt: { fontStyle: 'italic', fontSize: 14.5 },
  replyArrow: { color: C.accent, fontSize: 18, fontWeight: '700', marginRight: 8 },
  quote: { borderLeftWidth: 3, borderRadius: 8, paddingHorizontal: 8, paddingVertical: 5, marginBottom: 5 },
  quoteMine: { borderLeftColor: '#f4ab77', backgroundColor: 'rgba(0,0,0,.18)' },
  quoteTheirs: { borderLeftColor: C.accent, backgroundColor: 'rgba(212,92,54,.09)' },
  quoteName: { fontSize: 12.5, fontWeight: '700' },
  quoteNameTheirs: { color: C.accent },
  quoteTxtMine: { color: 'rgba(255,255,255,.85)' },
  quoteBody: { fontSize: 13, lineHeight: 17 },
  quoteBodyTheirs: { color: C.ink },
  editBar: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingHorizontal: 14, paddingVertical: 8, backgroundColor: '#fdf3e4',
    borderTopWidth: 1, borderTopColor: C.line,
  },
  editTxt: { color: C.ink, fontSize: 13, fontWeight: '600' },
  bubble: { maxWidth: '75%', borderRadius: 16, padding: 10 },
  mine: { backgroundColor: C.green, borderBottomRightRadius: 4 },
  theirs: { backgroundColor: C.card, borderWidth: 1, borderColor: '#e4e6db', borderBottomLeftRadius: 4 },
  sender: { color: C.soft, fontSize: 11, marginBottom: 2 },
  orgtag: {
    color: '#fff', backgroundColor: C.accent, fontSize: 9, fontWeight: '700',
    borderRadius: 6, paddingHorizontal: 5, paddingVertical: 2, overflow: 'hidden',
    textTransform: 'uppercase', letterSpacing: 0.4, marginBottom: 2,
  },
  mineTxt: { color: '#fff' },
  theirTxt: { color: C.ink },
  time: { color: 'rgba(255,255,255,0.7)', fontSize: 10, marginTop: 3, alignSelf: 'flex-end' },
  composer: { flexDirection: 'row', padding: 10, gap: 8, borderTopWidth: 1, borderTopColor: C.line, backgroundColor: C.cream },
  input: {
    flex: 1, backgroundColor: C.card, borderWidth: 1, borderColor: '#d8ddd3',
    borderRadius: 99, paddingHorizontal: 16, paddingVertical: 10, color: C.ink,
  },
  send: { width: 44, height: 44, borderRadius: 22, backgroundColor: C.green, alignItems: 'center', justifyContent: 'center' },
});
