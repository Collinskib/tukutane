import React, { useCallback, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { showAlert } from '../lib/sheet';
import { openChat } from '../lib/chat';
import { router, useFocusEffect } from 'expo-router';
import { api } from '../lib/api';
import { Avatar, Btn, Card, Empty, Input, Loading, Screen } from '../components/ui';
import PersonCard from '../components/PersonCard';
import { C } from '../lib/theme';

type F = { id: number; name: string; photo: string; place: string; reqId: number };
type Sug = {
  id: number; name: string; photo: string; place: string;
  isFriend: boolean; rel: string | null; relRequester: number;
};

const NAV: [string, string][] = [
  ['Friends', '/friends'],
  ['Groups', '/groups'],
  ['Invites', '/invites'],
  ['People you may know', '/people'],
];

export default function Friends() {
  const [d, setD] = useState<any>(null);
  const [q, setQ] = useState('');
  const [sugs, setSugs] = useState<Sug[]>([]);
  const [sugsLoading, setSugsLoading] = useState(false);
  const [busy, setBusy] = useState(0);

  const load = useCallback(async () => {
    try {
      const d = await api('friends');
      setD(d);
      if (d.friends.length === 0) {
        setSugsLoading(true);
        try { setSugs(((await api('people')).items ?? []).slice(0, 6)); } catch { /* offline */ }
        setSugsLoading(false);
      }
    } catch { /* offline */ }
  }, []);
  useFocusEffect(useCallback(() => { load(); }, [load]));

  if (!d) return <Screen bottom><Loading /></Screen>;

  const act = async (uid: number, action: string) => {
    try { await api('friend', {}, { uid, do: action }); load(); }
    catch (e: any) { showAlert('Oops', e.message); }
  };

  const connect = async (p: Sug) => {
    if (busy === p.id) return;
    setBusy(p.id);
    try {
      await api('friend', {}, { uid: p.id, do: 'send' });
      setSugs((list) => list.map((x) => x.id === p.id ? { ...x, rel: 'pending', relRequester: -1 } : x));
    } catch (e: any) { showAlert('Oops', e.message); }
    setBusy(0);
  };

  const ql = q.trim().toLowerCase();
  const match = (p: F) => !ql || p.name.toLowerCase().includes(ql) || (p.place || '').toLowerCase().includes(ql);
  const friends = d.friends.filter(match);
  const pending = d.pending.filter(match);
  const outgoing = d.outgoing.filter(match);
  const blocked = d.blocked.filter(match);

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

  const sugLabel = (p: Sug) =>
    p.isFriend ? 'Friends ✓' : p.rel === 'pending' ? 'Requested ✓' : 'Connect';

  return (
    <Screen pad={false} bottom>
      <ScrollView contentContainerStyle={{ padding: 16 }}>
        <Pressable onPress={() => router.back()}><Text style={s.back}>‹ Back</Text></Pressable>
        <Text style={s.h}>Friends</Text>

        <Input placeholder="Search friends…" value={q} onChangeText={setQ} />

        <View style={s.nav}>
          {NAV.map(([label, path]) => (
            <Pressable
              key={label}
              style={[s.navBtn, path === '/friends' && s.navBtnOn]}
              onPress={() => { if (path !== '/friends') router.push(path); }}>
              <Text style={[s.navT, path === '/friends' && s.navTOn]}>{label}</Text>
            </Pressable>
          ))}
        </View>

        {pending.length > 0 && (
          <>
            <Text style={s.sh}>Requests ({pending.length})</Text>
            <Card>
              {pending.map((p: F) => (
                <Row key={p.id} p={p}>
                  <View style={{ flexDirection: 'row', gap: 6 }}>
                    <Btn label="Accept" small onPress={() => act(p.id, 'accept')} />
                    <Btn label="✕" small ghost onPress={() => act(p.id, 'decline')} />
                  </View>
                </Row>
              ))}
            </Card>
          </>
        )}

        {friends.length > 0 ? (
          <View style={s.grid}>
            {friends.map((p: F, i: number) => (
              <PersonCard
                key={p.id} index={i} style={{ width: '48%' }}
                photo={p.photo} name={p.name} badge={p.place || undefined}
                action="Message" actionIcon="chatbubble"
                onAction={() => openChat(p.id)}
                onPress={() => router.push(`/user/${p.id}`)} />
            ))}
          </View>
        ) : ql ? (
          <Empty msg={`No friends match “${q}”.`} />
        ) : (
          <>
            <Empty msg="No friends yet — here are people you may know." />
            <Text style={s.sh}>People you may know</Text>
            {sugsLoading ? <Loading /> : (
              <View style={s.grid}>
                {sugs.map((p: Sug, i: number) => (
                  <PersonCard
                    key={p.id} index={i} style={{ width: '48%' }}
                    photo={p.photo} name={p.name} badge={p.place || undefined}
                    action={sugLabel(p)}
                    actionIcon={p.isFriend ? 'checkmark-done' : p.rel === 'pending' ? 'time' : 'person-add'}
                    actionDisabled={p.isFriend || p.rel === 'pending'}
                    onAction={() => connect(p)}
                    onPress={() => router.push(`/user/${p.id}`)} />
                ))}
                {sugs.length === 0 && <Text style={{ color: C.soft }}>No suggestions right now.</Text>}
              </View>
            )}
            <Pressable onPress={() => router.push('/people')}><Text style={s.more}>See more people →</Text></Pressable>
          </>
        )}

        {outgoing.length > 0 && (
          <>
            <Text style={s.sh}>Sent requests</Text>
            <Card>
              {outgoing.map((p: F) => (
                <Row key={p.id} p={p}>
                  <Btn label="Cancel" small ghost onPress={() => act(p.id, 'cancel')} />
                </Row>
              ))}
            </Card>
          </>
        )}

        {blocked.length > 0 && (
          <>
            <Text style={s.sh}>Blocked</Text>
            <Card>
              {blocked.map((p: F) => (
                <Row key={p.id} p={p}>
                  <Btn label="Unblock" small ghost onPress={() => act(p.id, 'unblock')} />
                </Row>
              ))}
            </Card>
          </>
        )}
      </ScrollView>
    </Screen>
  );
}

const s = StyleSheet.create({
  back: { color: C.green, fontWeight: '600', marginBottom: 10 },
  h: { fontSize: 24, fontWeight: '700', color: C.ink, marginBottom: 12 },
  nav: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 10, marginBottom: 14 },
  navBtn: {
    paddingHorizontal: 14, paddingVertical: 8, borderRadius: 99,
    borderWidth: 1, borderColor: '#d8ddd3', backgroundColor: C.card,
  },
  navBtnOn: { backgroundColor: C.green, borderColor: C.green },
  navT: { fontWeight: '700', fontSize: 13, color: C.ink },
  navTOn: { color: '#fff' },
  sh: { fontWeight: '700', color: C.ink, marginTop: 8, marginBottom: 8 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'space-between', marginTop: 4 },
  row: { flexDirection: 'row', alignItems: 'center', paddingVertical: 7, gap: 8 },
  more: { color: C.green, fontWeight: '600', marginTop: 10 },
});
