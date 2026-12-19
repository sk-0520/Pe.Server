import { JSX } from "react/jsx-runtime";
import { Box, List, ListItemButton, ListItemText } from "@mui/material";

function NavigatorMenu(): JSX.Element {
	//TODO: アカウント分岐

	return <Box component="menu">
		<List>
			<ListItemButton href="/">
				<ListItemText>トップ</ListItemText>
			</ListItemButton>
			<ListItemButton href="/management/setup">
				<ListItemText>セットアップ</ListItemText>
			</ListItemButton>
			<ListItemButton href="/account/user">
				<ListItemText>ユーザー情報</ListItemText>
			</ListItemButton>
			<ListItemButton href="/management">
				<ListItemText>管理</ListItemText>
			</ListItemButton>
			<ListItemButton href="/account/logout">
				<ListItemText>ログアウト</ListItemText>
			</ListItemButton>
			<ListItemButton href="/account/login">
				<ListItemText>ログイン</ListItemText>
			</ListItemButton>
			<ListItemButton href="/account/signup">
				<ListItemText>ユーザー登録</ListItemText>
			</ListItemButton>
		</List>
	</Box>;
}

export function Navigator(): JSX.Element {
	return <Box component="nav"><NavigatorMenu /></Box>;
}
