import {
	Box,
	List,
	ListItem,
	ListItemButton,
	ListItemText,
} from "@mui/material";
import type { JSX } from "react/jsx-runtime";

export interface FooterProps {
	readonly isMobile: boolean;
}

export function Footer(props: FooterProps): JSX.Element {
	const { isMobile } = props;

	return (
		<Box
			component="footer"
			sx={(theme) => ({
				position: "fixed",
				bottom: 0,
				left: 0,
				right: 0,
				height: "30px",
				display: "flex",
				justifyContent: "center",
				backgroundColor: theme.palette.layout.footer,
				color: theme.palette.text.primary,
				boxShadow: isMobile
					? "none"
					: `0 0 4px 2px ${theme.palette.layout.footer}`,
				zIndex: 1100,
			})}
		>
			<List
				component="ul"
				disablePadding
				sx={{
					display: "flex",
					height: "100%",
					margin: 0,
					padding: 0,
					listStyle: "none",
				}}
			>
				<ListItem disablePadding sx={{ height: "100%" }}>
					<ListItemButton
						component="a"
						href="/"
						sx={{
							height: "100%",
							padding: "0 16px",
							color: "inherit",
							textDecoration: "none",
						}}
					>
						<ListItemText primary="トップページ" />
					</ListItemButton>
				</ListItem>
				<ListItem disablePadding sx={{ height: "100%" }}>
					<ListItemButton
						component="a"
						href="/about"
						sx={{
							height: "100%",
							padding: "0 16px",
							color: "inherit",
							textDecoration: "none",
						}}
					>
						<ListItemText primary="このサイトについて" />
					</ListItemButton>
				</ListItem>
			</List>
		</Box>
	);
}
