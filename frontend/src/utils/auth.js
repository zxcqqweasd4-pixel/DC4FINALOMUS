export function getHomeRoute(user) {
  return user?.role === 'admin' ? '/admin' : '/'
}
