import { Navigate, Outlet } from 'react-router-dom'
import { useAuth } from '../hooks/useAuth.js'

function RoleRoute({ allowedRoles }) {
  const { user } = useAuth()

  return allowedRoles.includes(user?.role)
    ? <Outlet />
    : <Navigate to="/not-authorized" replace />
}

export default RoleRoute
