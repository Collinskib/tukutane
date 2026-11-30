import React, { useCallback, useRef, useState } from 'react';
import { FlatList, Pressable, StyleSheet, Text, View, RefreshControl } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import { openChat } from '../lib/chat';
import { api } from '../lib/api';
import { useAuth } from '../lib/store';
import { Avatar, Btn, Card, Chip, Empty, Err, Input, Loading, Screen, Select } from '../components/ui';
import PersonCard from '../components/PersonCard';
import { C } from '../lib/theme';

type P = {
  id: number; name: string; photo: string; place: string; bio: string; funFact: string;
  gender: string; age: string; isFriend: boolean; rel: string | null;
  relRequester: number; shared: string[];
};
type F = { id: number; name: string; photo: string; place: string; reqId: number };

export default function People() {
  const { meta, user } = useAuth();
  const [tab, setTab] = useState<'friends' | 'add' | 'requests'>('add');
  const [items, setItems] = useState<P[]>([]);
  const [fd, setFd] = useState<{ friends: F[]; pending: F[]; outgoing: F[] }>({ friends: [], pending: [], outgoing: [] });
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [err, setErr] = useState('');
  const [busy, setBusy] = useState(0);
  const [f, setF] = useState({ county: '', area: '', interest: '', q: '' });
  const deb = useRef<ReturnType<typeof setTimeout> | null>(null);

  const load = useCallback(async (ff = f) => {
    try {
      const [d, fr] = await Promise.all([api('people', ff), api('friends')]);
      setItems(d.items); setFd(fr); setErr('');
    } catch (e: any) { setErr(e.message); }
    setLoading(false); setRefreshing(false);
  }, [f]);

  useFocusEffect(useCallback(() => { setLoading(true); load(); }, [load]));
  const onSearch = (q: string) => {
    setF((p) => ({ ...p, q }));
    if (deb.current) clearTimeout(deb.current);
    deb.current = setTimeout(() => { setLoading(true); load({ ...f, q }); }, 350);
  };
  const subs = f.county ? Object.keys(meta?.areas?.[f.county] ?? {}) : [];

  const act = async (p: P) => {
    if (p.isFriend || busy === p.id) return;
    const do_ = p.rel === 'pending'
      ? (p.relRequester === user?.id ? 'cancel' : 'accept')
      : 'send';
    setBusy(p.id);
    try {
      await api('friend', {}, { uid: p.id, do: do_ });
      setItems((list) => list.map((x) => x.id === p.id
        ? do_ === 'send'
          ? { ...x, rel: 'pending', relRequester: user?.id ?? 0 }
          : do_ === 'accept'
            ? { ...x, isFriend: true, rel: null }
            : { ...x, rel: null, relRequester: 0 }
        : x));
      api('friends').then(setFd).catch(() => {});
    } catch { /* transient — leave state */ }
    setBusy(0);
  };

  const req = async (uid: number, action: string) => {
    try { await api('friend', {}, { uid, do: action }); api('friends').then(setFd).catch(() => {}); }
    catch { /* transient */ }
  };

  const message = (uid: number) => openChat(uid);

  const label = (p: P) =>
    p.isFriend ? 'Friends ✓'
    : p.rel === 'pending' ? (p.relRequester === user?.id ? 'Requested ✓' : 'Accept')
    : 'Connect';

  const Row = ({ p, children }: { p: F; children?: React.ReactNode }) => (
    <View style={s.row}>
      <Pressable style={{ flexDirection: 'row', alignItems: 'center', flex: 1 }} onPress={() => router.push(`/user/${p.id}`)}>
        <Avatar photo={p.photo} name={p.name} size={40} />
        <View style={{ marginLeft: 10, flex: 1 }}>
          <Text style={{ fontWeight: '600', color: C.ink }}>{p.name}</Text>
          {!!p.place && <Text style={{ color: C.soft, fontSize: 12 }}>{p.place}</Text>}
        </View>
      </Pressable>
      {children}
    </View>
  );

  const tabs = (
    <View style={s.tabs}>
      {([['friends', 'Friends'], ['add', 'Add friends'], ['requests', `Requests${fd.pending.length ? ` (${fd.pending.length})` : ''}`]] as const).map(([k, t]) => (
        <Pressable key={k} style={[s.tab, tab === k && s.tabOn]} onPress={() => setTab(k)}>
          <Text style={[s.tabT, tab === k && s.tabOnT]}>{t}</Text>
        </Pressable>
      ))}
    </View>
  );

  if (tab !== 'add') {
    return (
      <Screen pad={false}>
        <View style={{ padding: 16 }}>
          <Pressable onPress={() => router.back()}><Text style={s.back}>‹ Back</Text></Pressable>
          {tabs}
        </View>
        <FlatList
          data={tab === 'friends' ? fd.friends : []}
          keyExtractor={(p) => String(p.id)}
          numColumns={2}
          columnWrapperStyle={{ gap: 10 }}
          contentContainerStyle={{ paddingHorizontal: 16, paddingBottom: 120 }}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={C.green} />}
          renderItem={({ item: p, index }) => (
            <PersonCard
              index={index} style={{ flex: 1 }}
              photo={p.photo} name={p.name} badge={p.place || undefined}
              action="Message" actionIcon="chatbubble"
              onAction={() => message(p.id)}
              onPress={() => router.push(`/user/${p.id}`)} />
          )}
          ListHeaderComponent={
            tab === 'requests' ? (() => (
              <View>
                {fd.pending.length > 0 && (
                  <>
                    <Text style={s.sh}>Waiting on you ({fd.pending.length})</Text>
                    <Card>
                      {fd.pending.map((p) => (
                        <Row key={p.id} p={p}>
                          <View style={{ flexDirection: 'row', gap: 6 }}>
                            <Btn label="Accept" small onPress={() => req(p.id, 'accept')} />
                            <Btn label="✕" small ghost onPress={() => req(p.id, 'decline')} />
                          </View>
                        </Row>
                      ))}
                    </Card>
                  </>
                )}
                {fd.outgoing.length > 0 && (
                  <>
                    <Text style={s.sh}>Sent by you ({fd.outgoing.length})</Text>
                    <Card>
                      {fd.outgoing.map((p) => (
                        <Row key={p.id} p={p}>
                          <Btn label="Cancel" small ghost onPress={() => req(p.id, 'cancel')} />
                        </Row>
                      ))}
                    </Card>
                  </>
                )}
              </View>
            )) : undefined
          }
          ListEmptyComponent={() => (loading ? <Loading /> : (
            tab === 'requests'
              ? (fd.pending.length || fd.outgoing.length ? null : <Empty msg="No requests right now." />)
              : <Empty msg="No friends yet — find your people in Add friends." />
          ))}
        />
      </Screen>
    );
  }

  return (
    <Screen>
      <FlatList
        data={items}
        keyExtractor={(p) => String(p.id)}
        numColumns={2}
        columnWrapperStyle={{ gap: 10 }}
        contentContainerStyle={{ paddingBottom: 40 }}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={C.green} />}
        ListHeaderComponent={
          <View>
            <Pressable onPress={() => router.back()}><Text style={s.back}>‹ Back</Text></Pressable>
            {tabs}
            <Input placeholder="Search people…" value={f.q} onChangeText={onSearch} />
            <View style={{ flexDirection: 'row', gap: 8, marginTop: 8, marginBottom: 8 }}>
              <View style={{ flex: 1 }}>
                <Select value={f.county}
                  options={[{ value: '', label: 'All counties' }, ...(meta?.counties ?? []).map((c) => ({ value: c, label: c }))]}
                  onChange={(v) => { const nf = { ...f, county: v, area: '' }; setF(nf); setLoading(true); load(nf); }} />
              </View>
              <View style={{ flex: 1 }}>
                <Select value={f.area}
                  options={[{ value: '', label: 'Any area' }, ...subs.map((a) => ({ value: a, label: a }))]}
                  onChange={(v) => { const nf = { ...f, area: v }; setF(nf); setLoading(true); load(nf); }} />
              </View>
            </View>
            <FlatList horizontal data={['', ...(meta?.categories ?? [])]} keyExtractor={(c) => c || 'all'}
              showsHorizontalScrollIndicator={false} style={{ marginBottom: 6 }}
              renderItem={({ item: c }) => (
                <Chip label={c || 'All interests'} active={f.interest === c}
                  onPress={() => { const nf = { ...f, interest: c }; setF(nf); setLoading(true); load(nf); }} />
              )} />
            <Err msg={err} />
            {loading && <Loading />}
          </View>
        }
        renderItem={({ item: p, index }) => (
          <PersonCard
            index={index} style={{ flex: 1 }}
            photo={p.photo} name={p.name}
            badge={p.place || undefined}
            sub={p.shared?.length ? `✓ ${p.shared[0]}` : [p.age, p.gender].filter(Boolean).join(' · ')}
            action={label(p)}
            actionIcon={p.isFriend ? 'checkmark-done' : p.rel === 'pending' ? (p.relRequester === user?.id ? 'time' : 'checkmark') : 'person-add'}
            actionDisabled={p.isFriend || (p.rel === 'pending' && p.relRequester === user?.id)}
            onAction={() => act(p)}
            onPress={() => router.push(`/user/${p.id}`)} />
        )}
        ListEmptyComponent={() => (loading ? null : <Empty msg="No one matches — try widening your filters." />)}
      />
    </Screen>
  );
}

const s = StyleSheet.create({
  back: { color: C.green, fontWeight: '600', marginBottom: 10 },
  tabs: {
    flexDirection: 'row', gap: 3, marginBottom: 12,
    backgroundColor: '#f0e8e0', borderRadius: 99, padding: 4,
  },
  tab: { flex: 1, alignItems: 'center', paddingVertical: 8, borderRadius: 99 },
  tabOn: {
    backgroundColor: '#fff',
    shadowColor: '#3f2c1e', shadowOpacity: 0.12, shadowRadius: 4, shadowOffset: { width: 0, height: 1 },
    elevation: 2,
  },
  tabT: { fontWeight: '600', fontSize: 12.5, color: C.soft },
  tabOnT: { color: C.ink, fontWeight: '700' },
  sh: { fontWeight: '700', color: C.ink, marginTop: 4, marginBottom: 8 },
  row: { flexDirection: 'row', alignItems: 'center', paddingVertical: 7, gap: 8 },
});
