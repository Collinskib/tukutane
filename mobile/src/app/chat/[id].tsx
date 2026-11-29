import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { FlatList, Image, KeyboardAvoidingView, Modal, PanResponder, Platform, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { showAlert } from '../../lib/sheet';
import { router, useLocalSearchParams } from 'expo-router';
import { useEventListener } from 'expo';
import * as ImagePicker from 'expo-image-picker';
import * as DocumentPicker from 'expo-document-picker';
import { useAudioRecorder, useAudioPlayer, useAudioPlayerStatus, RecordingPresets, requestRecordingPermissionsAsync } from 'expo-audio';
import { useVideoPlayer, VideoView } from 'expo-video';
import { api, apiUpload, fetchViewOnce, imgUrl } from '../../lib/api';
import { Avatar, Screen } from '../../components/ui';
import ImageEditor from '../../components/ImageEditor';
import { C } from '../../lib/theme';

type Msg = {
  id: number; mine: boolean; body: string; time: string; at?: string;
  att?: string; attName?: string; attKind?: string;
  viewOnce?: boolean; opened?: boolean;
  status?: 'sent' | 'delivered' | 'read';
  edited?: boolean; deleted?: boolean;
  trimStart?: number | null; trimEnd?: number | null;
  reply?: { id: number; mine: boolean; name: string; body: string; kind?: string | null; deleted?: boolean } | null;
};
type Staged = { uri: string; name: string; mime: string; kind: 'image' | 'audio' | 'video' | 'file'; trimStart?: number; trimEnd?: number };
type Presence = { online: boolean; lastSeen?: string | null };

const VO_LABEL: Record<string, string> = { audio: 'voice note', video: 'video', image: 'photo' };

const fmtSecs = (s: number) => `${Math.floor(s / 60)}:${String(Math.floor(s % 60)).padStart(2, '0')}`;

function presenceLabel(p?: Presence | null, typing?: boolean): { text: string; live: boolean } {
  if (typing) return { text: 'typing…', live: true };
  if (!p) return { text: '', live: false };
  if (p.online) return { text: 'online', live: true };
  if (!p.lastSeen) return { text: '', live: false };
  const t = new Date(p.lastSeen.replace(' ', 'T'));
  const now = new Date();
  const sameDay = t.toDateString() === now.toDateString();
  const yday = new Date(now.getTime() - 864e5).toDateString() === t.toDateString();
  const hm = t.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
  const day = sameDay ? '' : yday ? 'yesterday ' : t.toLocaleDateString([], { weekday: 'short' }) + ' ';
  return { text: `last seen ${day}${hm}`, live: false };
}

// Deterministic fake-waveform heights per message.
function wave(seed: number): number[] {
  const out: number[] = [];
  let x = seed || 1;
  for (let i = 0; i < 26; i++) { x = (x * 1103515245 + 12345) % 2147483648; out.push(0.25 + (x % 1000) / 1400); }
  return out;
}

function AudioBubble({ uri, mine, seed }: { uri: string; mine: boolean; seed: number }) {
  const player = useAudioPlayer(uri);
  const st = useAudioPlayerStatus(player);
  const bars = useMemo(() => wave(seed), [seed]);
  const dur = st.duration || 0;
  const pos = st.playing || st.currentTime > 0 ? st.currentTime : 0;
  const toggle = () => {
    if (st.playing) player.pause();
    else { if (pos >= dur - 0.2) player.seekTo(0); player.play(); }
  };
  const fg = mine ? '#fff' : C.green;
  const dim = mine ? 'rgba(255,255,255,.35)' : 'rgba(33,78,60,.22)';
  return (
    <Pressable onPress={toggle} style={b.audio}>
      <View style={[b.audioBtn, mine ? b.audioBtnMine : b.audioBtnTheirs]}>
        <Text style={{ color: '#fff', fontSize: 13, marginLeft: st.playing ? 0 : 2 }}>{st.playing ? '⏸' : '▶'}</Text>
      </View>
      <View style={b.bars}>
        {bars.map((h, i) => {
          const played = dur > 0 && i / bars.length <= pos / dur;
          return <View key={i} style={[b.bar, { height: 4 + h * 18, backgroundColor: played ? fg : dim }]} />;
        })}
      </View>
      <Text style={[b.dur, mine ? { color: 'rgba(255,255,255,.75)' } : { color: C.soft }]}>
        {fmtSecs(st.playing || pos > 0 ? pos : dur)}
      </Text>
    </Pressable>
  );
}

function VideoBubble({ uri, trimStart, trimEnd }: { uri: string; trimStart?: number | null; trimEnd?: number | null }) {
  const player = useVideoPlayer(uri, (p) => {
    p.timeUpdateEventInterval = 0.25;
    if (trimStart) p.currentTime = trimStart;
  });
  useEventListener(player, 'timeUpdate', ({ currentTime }) => {
    // eslint-disable-next-line react-hooks/immutability -- player control is by mutation
    if (trimEnd && currentTime >= trimEnd) { player.pause(); player.currentTime = trimStart ?? 0; }
  });
  return <VideoView player={player} style={b.video} contentFit="cover" nativeControls />;
}

// Dual-thumb range picker used to trim a staged video (seconds).
function TrimBar({ duration, start, end, onChange }: {
  duration: number; start: number; end: number; onChange: (s: number, e: number) => void;
}) {
  const [w, setW] = useState(0);
  const MIN = 0.5;
  // Fresh responders each render → closures always see current props.
  const mk = (which: 's' | 'e') => PanResponder.create({
    onStartShouldSetPanResponder: () => true,
    onPanResponderMove: (_ev, g) => {
      const dt = (g.dx / Math.max(w, 1)) * duration;
      if (which === 's') onChange(Math.max(0, Math.min(start + dt, end - MIN)), end);
      else onChange(start, Math.min(duration, Math.max(end + dt, start + MIN)));
    },
  });
  const sPan = mk('s');
  const ePan = mk('e');
  const pct = (t: number) => `${(t / Math.max(duration, 0.001)) * 100}%`;
  return (
    <View style={{ marginTop: 8 }} onLayout={(e) => setW(e.nativeEvent.layout.width)}>
      <View style={tb.track}>
        <View style={[tb.sel, { left: pct(start) as any, width: `${((end - start) / Math.max(duration, 0.001)) * 100}%` as any }]} />
        <View {...sPan.panHandlers} style={[tb.thumb, { left: pct(start) as any }]} />
        <View {...ePan.panHandlers} style={[tb.thumb, { right: `${100 - (end / Math.max(duration, 0.001)) * 100}%` as any }]} />
      </View>
      <Text style={tb.lbl}>✂ {fmtSecs(start)} – {fmtSecs(end)} of {fmtSecs(duration)}</Text>
    </View>
  );
}

// Staged video: preview + trim range picker; reports duration up on load.
function StageVideo({ att, onTrim }: { att: Staged; onTrim: (s: number, e: number) => void }) {
  const player = useVideoPlayer(att.uri);
  const [dur, setDur] = useState(0);
  useEventListener(player, 'statusChange', () => {
    if (!dur && player.duration > 0) { setDur(player.duration); onTrim(0, player.duration); }
  });
  return (
    <View>
      <VideoView player={player} style={b.video} contentFit="cover" />
      {dur > 0 && (
        <TrimBar duration={dur} start={att.trimStart ?? 0} end={att.trimEnd ?? dur} onChange={onTrim} />
      )}
    </View>
  );
}

// View-once chip: tap → stream once via the gated route → show inline.
function ViewOnceBubble({ m, onOpened }: { m: Msg; onOpened: (id: number, uri: string) => void }) {
  const [busy, setBusy] = useState(false);
  const label = `View once ${VO_LABEL[m.attKind ?? 'image'] ?? 'media'}`;
  if (m.opened) return <Text style={b.onceOpened}>✓ {label} — opened</Text>;
  if (m.mine) return <Text style={b.onceMine}>🔥 {label}</Text>;
  return (
    <Pressable style={({ pressed }) => [b.onceBtn, pressed && { opacity: 0.85 }]} disabled={busy} onPress={async () => {
      setBusy(true);
      try { onOpened(m.id, await fetchViewOnce(m.id)); }
      catch (e: any) { showAlert('Could not open', e?.message ?? 'It may already be viewed'); setBusy(false); }
    }}>
      <Text style={b.onceTxt}>🔥 {label} — {busy ? 'opening…' : 'tap to open'}</Text>
    </Pressable>
  );
}

function dayLabel(at?: string): string | null {
  if (!at) return null;
  const d = new Date(at.replace(' ', 'T'));
  const now = new Date();
  if (d.toDateString() === now.toDateString()) return 'Today';
  if (d.toDateString() === new Date(now.getTime() - 864e5).toDateString()) return 'Yesterday';
  return d.toLocaleDateString([], { weekday: 'long', month: 'short', day: 'numeric' });
}

export default function ChatThread() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const [items, setItems] = useState<Msg[]>([]);
  const [other, setOther] = useState<any>(null);
  const [presence, setPresence] = useState<Presence | null>(null);
  const [typing, setTyping] = useState(false);
  const [muted, setMuted] = useState(false);
  const [body, setBody] = useState('');
  const typingPing = useRef(0);
  const [att, setAtt] = useState<Staged | null>(null);
  const [once, setOnce] = useState(false);
  const [voUris, setVoUris] = useState<Record<number, string>>({});
  const [recSecs, setRecSecs] = useState(0);
  const [viewer, setViewer] = useState<string | null>(null);
  const [editing, setEditing] = useState<Msg | null>(null);
  const [replying, setReplying] = useState<Msg | null>(null);
  const [sel, setSel] = useState<Set<number>>(new Set());
  const [editorOpen, setEditorOpen] = useState(false);
  const lastId = useRef(0);
  const flat = useRef<FlatList>(null);
  const recTimer = useRef<ReturnType<typeof setInterval> | null>(null);
  const recorder = useAudioRecorder(RecordingPresets.HIGH_QUALITY);
  const [recording, setRecording] = useState(false);

  const load = useCallback(async () => {
    try {
      const d = await api('messages', { conv: id, after: lastId.current });
      if (d.items.length) {
        lastId.current = Math.max(lastId.current, d.items[d.items.length - 1].id);
        // An in-flight poll can re-return a message an optimistic send just
        // appended — dedupe by id or React hits duplicate keys.
        setItems((old) => {
          const seen = new Set(old.map((m: any) => m.id));
          const fresh = d.items.filter((m: any) => !seen.has(m.id));
          return fresh.length ? [...old, ...fresh] : old;
        });
      }
      // Upgrade ticks + reflect edits/deletes on already-rendered bubbles.
      if (d.updates) {
        setItems((old) => old.map((m) => {
          const u = d.updates[m.id];
          if (!u) return m;
          const next = { ...m };
          if (m.mine && u.status && u.status !== m.status) next.status = u.status;
          if (u.deleted && !m.deleted) { next.deleted = true; next.body = ''; next.att = undefined; next.attKind = undefined; }
          else if (u.edited !== !!m.edited || u.body !== m.body) { next.edited = !!u.edited; next.body = u.body; }
          return next;
        }));
      }
      setOther(d.other); setTyping(!!d.typing); setMuted(!!d.muted);
      if (d.presence) setPresence(d.presence);
    } catch { /* blocked/offline */ }
  }, [id]);

  useEffect(() => {
    load();
    const t = setInterval(load, 3000);
    return () => clearInterval(t);
  }, [load]);

  const send = async () => {
    const b = body.trim();
    if (editing) {
      const mid = editing.id; setEditing(null); setBody('');
      try {
        await api('messages', {}, { conv: Number(id), do: 'edit', id: mid, body: b });
        setItems((old) => old.map((m) => m.id === mid ? { ...m, body: b, edited: true } : m));
      } catch (e: any) { showAlert('Couldn’t edit', e.message); setEditing(editing); setBody(b); }
      return;
    }
    if (!b && !att) return;
    setBody(''); const a = att; setAtt(null); const vo = once; setOnce(false);
    const rep = replying; setReplying(null);
    try {
      const extra: Record<string, any> = { conv: Number(id), body: b, view_once: vo ? 1 : 0 };
      if (a?.kind === 'video' && a.trimEnd) { extra.trim_start = a.trimStart ?? 0; extra.trim_end = a.trimEnd; }
      if (rep) extra.reply_to = rep.id;
      const d = a
        ? await apiUpload('messages', {}, { uri: a.uri, name: a.name, type: a.mime }, extra)
        : await api('messages', {}, { conv: Number(id), body: b, ...(rep ? { reply_to: rep.id } : {}) });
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
    const allMine = chosen.length > 0 && chosen.every((m) => m.mine && !m.deleted);
    const n = sel.size;
    showAlert(`Delete ${n} message${n === 1 ? '' : 's'}?`, '', [
      { text: 'Cancel', style: 'cancel' as const },
      { text: 'Delete for me', onPress: () => delSelGo('me') },
      ...(allMine ? [{ text: 'Delete for everyone', style: 'destructive' as const, onPress: () => delSelGo('everyone') }] : []),
    ]);
  };
  const delSelGo = async (forWhom: 'me' | 'everyone') => {
    const ids = [...sel]; setSel(new Set());
    try {
      const d = await api('messages', {}, { conv: Number(id), do: 'delete', for: forWhom, ids: ids.join(',') });
      if (forWhom === 'me') {
        const gone = new Set<number>(d.hidden ?? ids);
        setItems((old) => old.filter((m) => !gone.has(m.id)));
      } else {
        const gone = new Set<number>(d.deleted ?? []);
        setItems((old) => old.map((m) => gone.has(m.id)
          ? { ...m, deleted: true, body: '', att: undefined, attKind: undefined } : m));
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
    showAlert(`Report ${other?.name ?? 'this user'}'s message?`, 'Tell us briefly what’s wrong.', [
      { text: 'Cancel', style: 'cancel' as const },
      ...['Spam', 'Harassment', 'Unsafe or harmful'].map((reason) => ({
        text: reason,
        onPress: async () => {
          try { await api('report', {}, { type: 'message', id: m.id, reason }); showAlert('Report sent', 'Thanks — we’ll review it.'); }
          catch (e: any) { showAlert('Couldn’t report', e.message); }
        },
      })),
    ]);
  };

  const selecting = sel.size > 0;
  const selOne = sel.size === 1 ? items.find((x) => sel.has(x.id)) : undefined;
  const canEditSel = !!selOne && selOne.mine && !selOne.deleted && !!selOne.body;
  const canReplySel = !!selOne && !selOne.deleted;
  const canRepSel = !!selOne && !selOne.mine;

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

  const menu = () => other && showAlert(other.name, '', [
    { text: muted ? '🔔  Unmute' : '🔕  Mute', onPress: () => api('messages', {}, { conv: Number(id), do: 'mute', on: !muted }).then(() => setMuted(!muted)) },
    { text: '👤  View profile', onPress: () => router.push(`/user/${other.id}`) },
    {
      text: '🚫  Block', style: 'destructive', onPress: () => showAlert(`Block ${other.name}?`, 'You won’t see or message each other.', [
        { text: 'Cancel', style: 'cancel' },
        { text: 'Block', style: 'destructive', onPress: () => api('friend', {}, { uid: other.id, do: 'block' }).then(() => router.back()) },
      ]),
    },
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
      return <ViewOnceBubble m={m} onOpened={(mid, u) => {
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

  // Day separators + sender grouping (tighten tails inside a run) — sep rows
  // are first-class items; fragments in renderItem trip key warnings.
  type Row = { key: string; sep: string } | { key: string; msg: Msg; last: boolean };
  const rows = useMemo<Row[]>(() => {
    const out: Row[] = [];
    items.forEach((m, i) => {
      const sep = dayLabel(m.at);
      const prev = items[i - 1];
      const next = items[i + 1];
      const newDay = !prev || dayLabel(prev.at) !== sep;
      if (newDay && sep) out.push({ key: `sep-${m.id}`, sep });
      const last = !next || next.mine !== m.mine || dayLabel(next.at) !== sep;
      out.push({ key: `m-${m.id}`, msg: m, last });
    });
    return out;
  }, [items]);

  const sub = presenceLabel(presence, typing);
  const canSend = !!(body.trim() || att);

  return (
    <Screen pad={false} bottom>
      {/* android:softwareKeyboardLayoutMode=pan in app.json so KAV height
          doesn't double-adjust on standalone; Expo Go relies on it fully. */}
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : 'height'}>
        <View style={s.head}>
          {selecting ? (
            <>
              <Pressable onPress={() => setSel(new Set())} hitSlop={10} style={({ pressed }) => [s.iconBtn, pressed && { opacity: 0.6 }]}>
                <Text style={s.back}>✕</Text>
              </Pressable>
              <Text style={s.headTitle}>{sel.size} selected</Text>
              <View style={{ flex: 1 }} />
              {canReplySel && (
                <Pressable onPress={replySel} hitSlop={10} style={({ pressed }) => [s.iconBtn, pressed && { opacity: 0.6 }]}>
                  <Text style={s.menuDots}>↩</Text>
                </Pressable>
              )}
              {canRepSel && (
                <Pressable onPress={repSel} hitSlop={10} style={({ pressed }) => [s.iconBtn, pressed && { opacity: 0.6 }]}>
                  <Text style={s.menuDots}>⚑</Text>
                </Pressable>
              )}
              {canEditSel && (
                <Pressable onPress={editSel} hitSlop={10} style={({ pressed }) => [s.iconBtn, pressed && { opacity: 0.6 }]}>
                  <Text style={s.menuDots}>✏️</Text>
                </Pressable>
              )}
              <Pressable onPress={delSel} hitSlop={10} style={({ pressed }) => [s.iconBtn, pressed && { opacity: 0.6 }]}>
                <Text style={s.menuDots}>🗑</Text>
              </Pressable>
            </>
          ) : (
            <>
              <Pressable onPress={() => router.back()} hitSlop={10} style={({ pressed }) => [s.iconBtn, pressed && { opacity: 0.6 }]}>
                <Text style={s.back}>‹</Text>
              </Pressable>
              {other && (
                <Pressable style={({ pressed }) => [s.who, pressed && { opacity: 0.75 }]} onPress={() => router.push(`/user/${other.id}`)}>
                  <View>
                    <Avatar photo={other.photo} name={other.name} size={38} />
                    {sub.live && <View style={s.onlineDot} />}
                  </View>
                  <View style={{ flex: 1, minWidth: 0 }}>
                    <Text numberOfLines={1} style={s.headTitle}>{other.name}</Text>
                    {!!sub.text && (
                      <Text numberOfLines={1} style={[s.presence, sub.live && { color: C.green }]}>
                        {muted ? `🔇 ${sub.text}` : sub.text}
                      </Text>
                    )}
                  </View>
                </Pressable>
              )}
              <Pressable onPress={menu} hitSlop={10} style={({ pressed }) => [s.iconBtn, pressed && { opacity: 0.6 }]}>
                <Text style={s.menuDots}>⋮</Text>
              </Pressable>
            </>
          )}
        </View>

        <FlatList
          ref={flat} data={rows}
          keyExtractor={(r) => r.key}
          contentContainerStyle={{ paddingHorizontal: 12, paddingVertical: 10, flexGrow: 1 }}
          onContentSizeChange={() => flat.current?.scrollToEnd({ animated: false })}
          onScrollToIndexFailed={({ averageItemLength, index }) => {
            flat.current?.scrollToOffset({ offset: (averageItemLength || 60) * index });
            setTimeout(() => flat.current?.scrollToIndex({ index, viewPosition: 0.5 }), 100);
          }}
          ListEmptyComponent={
            <View style={s.empty}>
              <Text style={{ fontSize: 44 }}>👋</Text>
              <Text style={s.emptyTxt}>{other ? `Say hi to ${other.name}!` : 'Say hi!'}</Text>
            </View>
          }
          renderItem={({ item: r }) => {
            if ('sep' in r) return <View style={s.dayWrap}><Text style={s.day}>{r.sep}</Text></View>;
            const m = r.msg;
            return (
              <View style={[s.row, m.mine && { justifyContent: 'flex-end' }, r.last ? { marginBottom: 8 } : { marginBottom: 2 }, sel.has(m.id) && s.rowSel]}>
                <Pressable
                  onLongPress={() => { if (!selecting) setSel(new Set([m.id])); }}
                  onPress={() => { if (selecting) toggleSel(m); }}
                  delayLongPress={350}>
                  <View style={[s.bubble, m.mine ? s.mine : s.theirs, r.last && (m.mine ? s.mineTail : s.theirsTail), m.deleted && s.bubbleDel]}>
                    {m.deleted ? (
                      <Text style={[s.delTxt, m.mine ? s.mineTxt : s.theirTxt]}>🚫 This message was deleted</Text>
                    ) : (
                      <>
                        {m.reply && (
                          <Pressable onPress={() => {
                            const idx = rows.findIndex((x) => 'msg' in x && x.msg.id === m.reply!.id);
                            if (idx >= 0) flat.current?.scrollToIndex({ index: idx, viewPosition: 0.5 });
                          }} style={[s.quote, m.mine ? s.quoteMine : s.quoteTheirs]}>
                            <Text style={[s.quoteName, m.mine ? s.quoteTxtMine : s.quoteNameTheirs]} numberOfLines={1}>
                              {m.reply.mine ? 'You' : m.reply.name}
                            </Text>
                            <Text style={[s.quoteBody, m.mine ? s.quoteTxtMine : s.quoteBodyTheirs]} numberOfLines={2}>
                              {m.reply.deleted ? '🚫 deleted' : (m.reply.body || (m.reply.kind === 'image' ? '📷 Photo' : m.reply.kind === 'audio' ? '🎤 Voice note' : m.reply.kind === 'video' ? '🎬 Video' : '📄 File'))}
                            </Text>
                          </Pressable>
                        )}
                        {renderAttachment(m)}
                        {m.body ? <Text style={m.mine ? s.mineTxt : s.theirTxt}>{m.body}</Text> : null}
                      </>
                    )}
                    <Text style={[s.time, m.mine ? s.timeMine : s.timeTheirs]}>
                      {m.time}{m.edited ? ' · edited' : ''}
                      {m.mine && !m.deleted && (
                        <Text style={m.status === 'read' ? s.tickRead : undefined}>
                          {'  '}{m.status === 'sent' ? '✓' : '✓✓'}
                        </Text>
                      )}
                    </Text>
                  </View>
                </Pressable>
              </View>
            );
          }}
        />

        {replying && (
          <View style={s.editBar}>
            <Text style={s.replyArrow}>↩</Text>
            <View style={{ flex: 1, minWidth: 0, borderLeftWidth: 3, borderLeftColor: C.accent, paddingLeft: 8 }}>
              <Text numberOfLines={1} style={[s.editTxt, { fontWeight: '700' }]}>
                {replying.mine ? 'You' : (other?.name ?? 'them')}
              </Text>
              <Text numberOfLines={1} style={s.editTxt}>
                {replying.body || (replying.attKind === 'image' ? '📷 Photo' : replying.attKind === 'audio' ? '🎤 Voice note' : replying.attKind === 'video' ? '🎬 Video' : '📄 File')}
              </Text>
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
            <Pressable onPress={cancelRecord} hitSlop={8} style={({ pressed }) => [s.round, s.roundGhost, pressed && { opacity: 0.7 }]}>
              <Text style={{ color: C.warn, fontSize: 16, fontWeight: '700' }}>✕</Text>
            </Pressable>
            <Pressable onPress={toggleRecord} hitSlop={8} style={({ pressed }) => [s.round, pressed && { opacity: 0.8 }]}>
              <Text style={{ color: '#fff', fontSize: 15 }}>⏹</Text>
            </Pressable>
          </View>
        ) : (
          <View style={s.composer}>
            <Pressable onPress={attach} hitSlop={8} style={({ pressed }) => [s.round, s.roundGhost, pressed && { opacity: 0.7 }]}>
              <Text style={{ color: C.green, fontSize: 20, marginTop: -2 }}>＋</Text>
            </Pressable>
            <TextInput
              style={s.input} value={body} onChangeText={(t) => {
                setBody(t);
                const now = Date.now();
                if (t.trim() && now - typingPing.current > 2500) {
                  typingPing.current = now;
                  api('messages', {}, { conv: Number(id), do: 'typing' }).catch(() => {});
                }
              }}
              placeholder="Message…" placeholderTextColor={C.soft} multiline
              onSubmitEditing={send} returnKeyType="send" blurOnSubmit />
            {canSend ? (
              <Pressable onPress={send} hitSlop={8} style={({ pressed }) => [s.round, pressed && { opacity: 0.8 }]}>
                <Text style={{ color: '#fff', fontSize: 17, fontWeight: '700', marginTop: -1 }}>↑</Text>
              </Pressable>
            ) : (
              <Pressable onPress={toggleRecord} hitSlop={8} style={({ pressed }) => [s.round, s.roundGhost, pressed && { opacity: 0.7 }]}>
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
  head: {
    flexDirection: 'row', alignItems: 'center', gap: 4, paddingHorizontal: 8,
    paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: C.line, backgroundColor: C.card,
  },
  iconBtn: { width: 38, height: 38, alignItems: 'center', justifyContent: 'center', borderRadius: 19 },
  back: { fontSize: 30, color: C.green, marginTop: -5 },
  who: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 10, paddingVertical: 2 },
  headTitle: { fontWeight: '700', color: C.ink, fontSize: 16 },
  presence: { color: C.soft, fontSize: 12, marginTop: 1 },
  onlineDot: {
    position: 'absolute', right: 0, bottom: 0, width: 11, height: 11, borderRadius: 6,
    backgroundColor: '#2e9e62', borderWidth: 2, borderColor: C.card,
  },
  menuDots: { fontSize: 22, color: C.green, fontWeight: '700' },
  dayWrap: { alignItems: 'center', marginVertical: 10 },
  day: {
    backgroundColor: '#eee9db', color: '#7a7461', fontSize: 11.5, fontWeight: '600',
    borderRadius: 99, paddingHorizontal: 12, paddingVertical: 4, overflow: 'hidden',
  },
  row: { flexDirection: 'row' },
  rowSel: { backgroundColor: C.accent + '1f', borderRadius: 14 },
  bubble: { maxWidth: '78%', borderRadius: 18, paddingHorizontal: 11, paddingTop: 8, paddingBottom: 6 },
  mine: { backgroundColor: C.green },
  theirs: { backgroundColor: C.card, borderWidth: 1, borderColor: '#e4e6db' },
  mineTail: { borderBottomRightRadius: 5 },
  theirsTail: { borderBottomLeftRadius: 5 },
  mineTxt: { color: '#fff', fontSize: 15.5, lineHeight: 21 },
  theirTxt: { color: C.ink, fontSize: 15.5, lineHeight: 21 },
  time: { fontSize: 10, marginTop: 2, alignSelf: 'flex-end', marginLeft: 30 },
  timeMine: { color: 'rgba(255,255,255,.65)' },
  tickRead: { color: '#f4ab77' },
  timeTheirs: { color: '#9aa294' },
  attImg: { width: 210, height: 210, borderRadius: 12, marginBottom: 4, backgroundColor: C.line },
  empty: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 8, paddingBottom: 60 },
  emptyTxt: { color: C.soft, fontSize: 15 },
  composer: {
    flexDirection: 'row', alignItems: 'flex-end', gap: 8, paddingHorizontal: 10,
    paddingVertical: 8, borderTopWidth: 1, borderTopColor: C.line, backgroundColor: C.card,
  },
  round: {
    width: 42, height: 42, borderRadius: 21, backgroundColor: C.green,
    alignItems: 'center', justifyContent: 'center',
  },
  roundGhost: { backgroundColor: '#eef0e8' },
  input: {
    flex: 1, backgroundColor: '#f5f4ec', borderWidth: 1, borderColor: '#e2e3d6',
    borderRadius: 21, paddingHorizontal: 15, paddingTop: 10, paddingBottom: 10,
    color: C.ink, fontSize: 15.5, maxHeight: 110,
  },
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
  editBar: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    marginHorizontal: 10, marginBottom: 6, paddingHorizontal: 12, paddingVertical: 7,
    backgroundColor: '#eee9db', borderRadius: 12,
  },
  editTxt: { color: C.ink, fontSize: 13, fontWeight: '600' },
  replyArrow: { color: C.accent, fontSize: 18, fontWeight: '700', marginRight: 8 },
  quote: {
    borderLeftWidth: 3, borderRadius: 8, paddingHorizontal: 8, paddingVertical: 5, marginBottom: 5,
  },
  quoteMine: { borderLeftColor: '#f4ab77', backgroundColor: 'rgba(0,0,0,.18)' },
  quoteTheirs: { borderLeftColor: C.accent, backgroundColor: 'rgba(212,92,54,.09)' },
  quoteName: { fontSize: 12.5, fontWeight: '700' },
  quoteNameTheirs: { color: C.accent },
  quoteTxtMine: { color: 'rgba(255,255,255,.85)' },
  quoteBody: { fontSize: 13, lineHeight: 17 },
  quoteBodyTheirs: { color: C.ink },
  bubbleDel: { opacity: 0.75 },
  delTxt: { fontStyle: 'italic', fontSize: 14.5 },
  viewerBg: { flex: 1, backgroundColor: 'rgba(10,14,12,0.94)', justifyContent: 'center' },
  viewerImg: { width: '100%', height: '82%' },
  viewerX: { position: 'absolute', top: 54, right: 22, color: '#fff', fontSize: 26, fontWeight: '700' },
  onceChip: {
    alignSelf: 'flex-start', marginTop: 5, borderWidth: 1, borderColor: C.line,
    borderRadius: 99, paddingHorizontal: 10, paddingVertical: 3,
  },
  onceChipOn: { backgroundColor: C.accent, borderColor: C.accent },
  onceChipTxt: { fontSize: 11.5, color: C.ink, fontWeight: '600' },
  stageX: { width: 32, height: 32, borderRadius: 16, alignItems: 'center', justifyContent: 'center', backgroundColor: '#f0efe7' },
});

const b = StyleSheet.create({
  audio: { flexDirection: 'row', alignItems: 'center', gap: 8, paddingVertical: 2, marginBottom: 2, minWidth: 170 },
  audioBtn: { width: 32, height: 32, borderRadius: 16, alignItems: 'center', justifyContent: 'center' },
  audioBtnMine: { backgroundColor: 'rgba(0,0,0,.25)' },
  audioBtnTheirs: { backgroundColor: C.green },
  bars: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 2, height: 24 },
  bar: { width: 3, borderRadius: 2 },
  dur: { fontSize: 10.5, fontVariant: ['tabular-nums'] },
  video: { width: 210, height: 158, borderRadius: 12, marginBottom: 4, backgroundColor: '#0c0f0a' },
  fileRow: { flexDirection: 'row', alignItems: 'center', gap: 7, marginBottom: 2, maxWidth: 190 },
  fileName: { fontSize: 13.5, flex: 1 },
  onceBtn: {
    backgroundColor: C.accent, borderRadius: 99, paddingHorizontal: 14, paddingVertical: 9,
    marginBottom: 3, alignSelf: 'flex-start',
  },
  onceTxt: { color: '#fff', fontWeight: '700', fontSize: 13 },
  onceMine: { color: 'rgba(255,255,255,.85)', fontWeight: '600', fontSize: 13, marginBottom: 3 },
  onceOpened: { color: '#9aa294', fontSize: 13, marginBottom: 3 },
});

const tb = StyleSheet.create({
  track: {
    height: 6, borderRadius: 3, backgroundColor: C.line, marginTop: 12,
    marginHorizontal: 10, position: 'relative',
  },
  sel: { position: 'absolute', top: 0, bottom: 0, backgroundColor: C.accent, borderRadius: 3 },
  thumb: {
    position: 'absolute', top: -9, width: 24, height: 24, borderRadius: 12,
    backgroundColor: '#fff', borderWidth: 2, borderColor: C.accent, marginLeft: -12,
  },
  lbl: { color: C.soft, fontSize: 11.5, marginTop: 10, textAlign: 'center', fontVariant: ['tabular-nums'] },
});
