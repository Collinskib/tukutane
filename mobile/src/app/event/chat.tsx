import React, { useCallback, useEffect, useRef, useState } from 'react';
import { FlatList, Image, KeyboardAvoidingView, Modal, Platform, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { showAlert } from '../../lib/sheet';
import { router, useLocalSearchParams } from 'expo-router';
import * as ImagePicker from 'expo-image-picker';
import * as DocumentPicker from 'expo-document-picker';
import { useAudioRecorder, RecordingPresets, requestRecordingPermissionsAsync } from 'expo-audio';
import { api, apiUpload, imgUrl } from '../../lib/api';
import { Avatar, Screen } from '../../components/ui';
import ImageEditor from '../../components/ImageEditor';
import { AudioBubble, VideoBubble, StageVideo, ViewOnceBubble, fmtSecs, b, type MediaMsg, type Staged } from '../../components/chatMedia';
import { C } from '../../lib/theme';

type Msg = MediaMsg & {
  body: string; time: string; name: string; photo: string;
  pinned: boolean; host?: boolean; edited?: boolean; deleted?: boolean;
  reply?: { id: number; mine: boolean; name: string; body: string; kind?: string | null; deleted?: boolean } | null;
};

const KIND_LABEL: Record<string, string> = { image: '📷 Photo', audio: '🎤 Voice note', video: '🎬 Video', file: '📄 File' };
const replyPreview = (r: NonNullable<Msg['reply']>) =>
  r.deleted ? '🚫 deleted' : (r.body || KIND_LABEL[r.kind ?? ''] || '…');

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
  const [att, setAtt] = useState<Staged | null>(null);
  const [once, setOnce] = useState(false);
  const [voUris, setVoUris] = useState<Record<number, string>>({});
  const [recSecs, setRecSecs] = useState(0);
  const [recording, setRecording] = useState(false);
  const [viewer, setViewer] = useState<string | null>(null);
  const [editorOpen, setEditorOpen] = useState(false);
  const flat = useRef<FlatList<Msg>>(null);
  const lastId = useRef(0);
  const recTimer = useRef<ReturnType<typeof setInterval> | null>(null);
  const recorder = useAudioRecorder(RecordingPresets.HIGH_QUALITY);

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
          if (u.deleted && !m.deleted) { next.deleted = true; next.body = ''; next.att = undefined; next.attKind = undefined; }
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
    if (!b && !att) return;
    setBody(''); const a = att; setAtt(null); const vo = once; setOnce(false);
    const rep = replying; setReplying(null);
    try {
      const extra: Record<string, any> = { id: Number(id), body: b, view_once: vo ? 1 : 0 };
      if (a?.kind === 'video' && a.trimEnd) { extra.trim_start = a.trimStart ?? 0; extra.trim_end = a.trimEnd; }
      if (rep) extra.reply_to = rep.id;
      const d = a
        ? await apiUpload('event-chat', {}, { uri: a.uri, name: a.name, type: a.mime }, extra)
        : await api('event-chat', {}, { id: Number(id), body: b, ...(rep ? { reply_to: rep.id } : {}) });
      lastId.current = d.message.id;
      setItems((old) => [...old, d.message]);
    } catch (e: any) {
      showAlert('Couldn’t send', e.message);
      setBody(b); setAtt(a); setOnce(vo);
    }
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
        setItems((old) => old.map((m) => gone.has(m.id) ? { ...m, deleted: true, body: '', att: undefined, attKind: undefined } : m));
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

  const stage = (uri: string, name: string, mime: string, kind: Staged['kind']) =>
    setAtt({ uri, name, mime, kind });

  const pickImage = async () => {
    const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 0.85 });
    const a = r.assets?.[0];
    if (!r.canceled && a) stage(a.uri, a.fileName ?? 'photo.jpg', a.mimeType ?? 'image/jpeg', 'image');
  };

  const pickVideo = async () => {
    const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['videos'], videoMaxDuration: 120 });
    const a = r.assets?.[0];
    if (!r.canceled && a) stage(a.uri, a.fileName ?? 'video.mp4', a.mimeType ?? 'video/mp4', 'video');
  };

  const pickDoc = async () => {
    const r = await DocumentPicker.getDocumentAsync({ copyToCacheDirectory: true });
    const a = r.assets?.[0];
    if (!r.canceled && a) stage(a.uri, a.name, a.mimeType ?? 'application/octet-stream', 'file');
  };

  const toggleRecord = async () => {
    if (recording) {
      setRecording(false);
      if (recTimer.current) clearInterval(recTimer.current);
      await recorder.stop();
      if (recorder.uri) stage(recorder.uri, 'voice-note.m4a', 'audio/mp4', 'audio');
      return;
    }
    const { granted } = await requestRecordingPermissionsAsync();
    if (!granted) { showAlert('Microphone needed', 'Allow mic access to send voice notes.'); return; }
    try {
      await recorder.prepareToRecordAsync();
      recorder.record();
      setRecording(true); setRecSecs(0);
      recTimer.current = setInterval(() => setRecSecs((x) => x + 1), 1000);
    } catch { showAlert('Could not record', 'Try again.'); }
  };

  const cancelRecord = async () => {
    setRecording(false);
    if (recTimer.current) clearInterval(recTimer.current);
    try { await recorder.stop(); } catch { /* nothing staged */ }
  };

  const attach = () => showAlert('Attach', '', [
    { text: '📷  Photo', onPress: pickImage },
    { text: '🎬  Video', onPress: pickVideo },
    { text: '🎤  Voice note', onPress: toggleRecord },
    { text: '📄  Document', onPress: pickDoc },
    { text: 'Cancel', style: 'cancel' },
  ]);

  const renderAttachment = (m: Msg) => {
    if (m.viewOnce && m.att) {
      const uri = voUris[m.id];
      if (uri) {
        if (m.attKind === 'video') return <VideoBubble uri={uri} trimStart={m.trimStart} trimEnd={m.trimEnd} />;
        if (m.attKind === 'audio') return <AudioBubble uri={uri} mine={m.mine} seed={m.id} />;
        return <Pressable onPress={() => setViewer(uri)}><Image source={{ uri }} style={s.attImg} /></Pressable>;
      }
      return <ViewOnceBubble m={m} eventChat onOpened={(mid, u) => {
        setVoUris((o) => ({ ...o, [mid]: u }));
        setItems((old) => old.map((x) => x.id === mid ? { ...x, opened: true } : x));
      }} />;
    }
    if (!m.att) return null;
    if (m.attKind === 'image') return (
      <Pressable onPress={() => setViewer(imgUrl(m.att)!)}>
        <Image source={{ uri: imgUrl(m.att) }} style={s.attImg} />
      </Pressable>
    );
    if (m.attKind === 'audio') return <AudioBubble uri={imgUrl(m.att)!} mine={m.mine} seed={m.id} />;
    if (m.attKind === 'video') return <VideoBubble uri={imgUrl(m.att)!} trimStart={m.trimStart} trimEnd={m.trimEnd} />;
    return (
      <View style={b.fileRow}>
        <Text style={{ fontSize: 17 }}>📄</Text>
        <Text numberOfLines={1} style={[b.fileName, m.mine ? { color: '#fff' } : { color: C.ink }]}>{m.attName || m.att}</Text>
      </View>
    );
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
                            {replyPreview(m.reply)}
                          </Text>
                        </Pressable>
                      )}
                      {renderAttachment(m)}
                      {m.body ? <Text style={m.mine ? s.mineTxt : s.theirTxt}>{m.body}</Text> : null}
                    </>
                  )}
                <Text style={[s.time, !m.mine && { color: '#9aa294' }]}>{m.time}{m.edited ? ' · edited' : ''}</Text>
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
              <Text numberOfLines={1} style={s.editTxt}>{replying.body || KIND_LABEL[replying.attKind ?? ''] || '…'}</Text>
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
        {recording ? (
          <View style={s.composer}>
            <View style={s.recPill}>
              <View style={s.recDot} />
              <Text style={s.recTime}>{fmtSecs(recSecs)}</Text>
              <Text style={s.recHint}>recording…</Text>
            </View>
            <Pressable onPress={cancelRecord} hitSlop={8} style={({ pressed }) => [s.send, s.sendGhost, pressed && { opacity: 0.7 }]}>
              <Text style={{ color: C.warn, fontSize: 16, fontWeight: '700' }}>✕</Text>
            </Pressable>
            <Pressable onPress={toggleRecord} hitSlop={8} style={({ pressed }) => [s.send, pressed && { opacity: 0.8 }]}>
              <Text style={{ color: '#fff', fontSize: 15 }}>⏹</Text>
            </Pressable>
          </View>
        ) : (
          <View style={s.composer}>
            <Pressable onPress={attach} hitSlop={8} style={({ pressed }) => [s.send, s.sendGhost, pressed && { opacity: 0.7 }]}>
              <Text style={{ color: C.green, fontSize: 20, marginTop: -2 }}>＋</Text>
            </Pressable>
            <TextInput
              style={s.input} value={body} onChangeText={setBody}
              placeholder="Message…" placeholderTextColor={C.soft} multiline
              onSubmitEditing={send} returnKeyType="send" blurOnSubmit />
            {body.trim() || att ? (
              <Pressable onPress={send} style={({ pressed }) => [s.send, pressed && { opacity: 0.8 }]}>
                <Text style={{ color: '#fff', fontSize: 17, fontWeight: '700', marginTop: -1 }}>↑</Text>
              </Pressable>
            ) : (
              <Pressable onPress={toggleRecord} hitSlop={8} style={({ pressed }) => [s.send, s.sendGhost, pressed && { opacity: 0.7 }]}>
                <Text style={{ fontSize: 17 }}>🎤</Text>
              </Pressable>
            )}
          </View>
        )}

        {att && (
          <View style={s.stageBar}>
            {att.kind === 'video' ? (
              <StageVideo att={att} onTrim={(ts, te) => setAtt((a) => a ? { ...a, trimStart: ts, trimEnd: te } : a)} />
            ) : (
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
                {att.kind === 'image'
                  ? <Image source={{ uri: att.uri }} style={s.stageThumb} />
                  : att.kind === 'audio'
                    ? <View style={{ flex: 1 }}><AudioBubble uri={att.uri} mine seed={0} /></View>
                    : <View style={[s.stageThumb, s.stageThumbPh]}><Text style={{ fontSize: 18 }}>📄</Text></View>}
                {att.kind !== 'audio' && (
                  <View style={{ flex: 1, minWidth: 0 }}>
                    <Text numberOfLines={1} style={s.stageName}>{att.name}</Text>
                  </View>
                )}
              </View>
            )}
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: att.kind === 'video' ? 4 : 8 }}>
              {att.kind === 'image' && (
                <Pressable onPress={() => setEditorOpen(true)} hitSlop={6} style={({ pressed }) => [s.onceChip, pressed && { opacity: 0.8 }]}>
                  <Text style={s.onceChipTxt}>✂ edit photo</Text>
                </Pressable>
              )}
              {att.kind !== 'file' && (
                <Pressable onPress={() => setOnce(!once)} hitSlop={6} style={({ pressed }) => [s.onceChip, once && s.onceChipOn, pressed && { opacity: 0.8 }]}>
                  <Text style={[s.onceChipTxt, once && { color: '#fff' }]}>🔥 view once</Text>
                </Pressable>
              )}
              <View style={{ flex: 1 }} />
              <Pressable onPress={() => { setAtt(null); setOnce(false); }} hitSlop={8} style={({ pressed }) => [s.stageX, pressed && { opacity: 0.6 }]}>
                <Text style={{ color: C.soft, fontSize: 15, fontWeight: '700' }}>✕</Text>
              </Pressable>
            </View>
          </View>
        )}
      </KeyboardAvoidingView>

      {/* Full-screen media viewer — taps anywhere to dismiss */}
      <Modal visible={!!viewer} transparent animationType="fade" onRequestClose={() => setViewer(null)}>
        <Pressable style={s.viewerBg} onPress={() => setViewer(null)}>
          {viewer && <Image source={{ uri: viewer }} style={s.viewerImg} resizeMode="contain" />}
          <Text style={s.viewerX}>✕</Text>
        </Pressable>
      </Modal>

      {att?.kind === 'image' && (
        <ImageEditor uri={att.uri} visible={editorOpen}
          onDone={(u) => { setAtt((a) => a ? { ...a, uri: u, name: 'edited.jpg', mime: 'image/jpeg' } : a); setEditorOpen(false); }}
          onCancel={() => setEditorOpen(false)} />
      )}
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
  attImg: { width: 210, height: 210, borderRadius: 12, marginBottom: 4, backgroundColor: C.line },
  composer: {
    flexDirection: 'row', alignItems: 'flex-end', padding: 10, gap: 8,
    borderTopWidth: 1, borderTopColor: C.line, backgroundColor: C.bg,
  },
  input: {
    flex: 1, backgroundColor: '#f5f4ec', borderWidth: 1, borderColor: '#e2e3d6',
    borderRadius: 21, paddingHorizontal: 15, paddingTop: 10, paddingBottom: 10,
    color: C.ink, fontSize: 15.5, maxHeight: 110,
  },
  send: { width: 42, height: 42, borderRadius: 21, backgroundColor: C.green, alignItems: 'center', justifyContent: 'center' },
  sendGhost: { backgroundColor: '#eef0e8' },
  recPill: {
    flex: 1, flexDirection: 'row', alignItems: 'center', gap: 8, height: 42,
    backgroundColor: '#f5f4ec', borderWidth: 1, borderColor: '#e2e3d6', borderRadius: 21, paddingHorizontal: 15,
  },
  recDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: '#c03221' },
  recTime: { color: C.ink, fontWeight: '700', fontSize: 14, fontVariant: ['tabular-nums'] },
  recHint: { color: C.soft, fontSize: 13, flex: 1 },
  stageBar: {
    marginHorizontal: 10, marginBottom: 8,
    backgroundColor: C.card, borderWidth: 1, borderColor: C.line, borderRadius: 14, padding: 8,
  },
  stageThumb: { width: 44, height: 44, borderRadius: 10, backgroundColor: C.line },
  stageThumbPh: { alignItems: 'center', justifyContent: 'center', backgroundColor: '#eef0e8' },
  stageName: { color: C.ink, fontSize: 13.5, fontWeight: '600' },
  stageX: { width: 32, height: 32, borderRadius: 16, alignItems: 'center', justifyContent: 'center', backgroundColor: '#f0efe7' },
  onceChip: {
    alignSelf: 'flex-start', marginTop: 5, borderWidth: 1, borderColor: C.line,
    borderRadius: 99, paddingHorizontal: 10, paddingVertical: 3,
  },
  onceChipOn: { backgroundColor: C.accent, borderColor: C.accent },
  onceChipTxt: { fontSize: 11.5, color: C.ink, fontWeight: '600' },
  viewerBg: { flex: 1, backgroundColor: 'rgba(10,14,12,0.94)', justifyContent: 'center' },
  viewerImg: { width: '100%', height: '82%' },
  viewerX: { position: 'absolute', top: 54, right: 22, color: '#fff', fontSize: 26, fontWeight: '700' },
});
