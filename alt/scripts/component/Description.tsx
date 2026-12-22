import { Box, type BoxProps } from "@mui/material";
import type { JSX } from "react/jsx-runtime";

export function DescriptionList(props: BoxProps<"dl">): JSX.Element {
	return <Box {...props} component="dl" />;
}

export function DescriptionTerm(props: BoxProps<"dt">): JSX.Element {
	return <Box {...props} component="dt" />;
}

export function DescriptionDetail(props: BoxProps<"dd">): JSX.Element {
	return <Box {...props} component="dd" />;
}
