import { Box, List, ListItemButton, ListItemText } from "@mui/material";
import { JSX } from "react/jsx-runtime";

export function Footer(): JSX.Element {
	return <Box component="footer">
		<List>
			<ListItemButton href="/">
				<ListItemText>トップ</ListItemText>
			</ListItemButton>
			<ListItemButton href="/about">
				<ListItemText>このサイトについて</ListItemText>
			</ListItemButton>
		</List>
	</Box>;
}
